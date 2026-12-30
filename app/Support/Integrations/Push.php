<?php

namespace App\Support\Integrations;

use Illuminate\Http\Client\Pool;
use Illuminate\Http\Client\Response;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use RuntimeException;

/** Push через Firebase Cloud Messaging. Без файла ключа сообщения только пишутся в лог */
class Push
{
    /** Одновременных запросов к Firebase */
    private const PARALLEL = 20;

    /** Возвращает число телефонов, для которых сообщение принято (или записано в лог) */
    public function send(int $userId, string $title, string $body): int
    {
        $tokens = DB::table('push_tokens')->where('user_id', $userId)->orderBy('id')->get();

        return $this->sendTo($tokens, ['ru' => $title], ['ru' => $body]);
    }

    /**
     * Каждый телефон получает текст на своём языке.
     *
     * @param Collection $tokens строки push_tokens
     * @param array{ru: string, kz?: ?string} $title
     */
    public function sendTo(Collection $tokens, array $title, array $body, ?string $route = null): int
    {
        $key = $this->key();
        if (! $key) {
            Log::info("PUSH (заглушка) devices={$tokens->count()}: {$title['ru']} — {$body['ru']}");

            return $tokens->count();
        }
        if ($tokens->isEmpty()) {
            return 0;
        }

        $access = $this->accessToken($key);
        $url = "https://fcm.googleapis.com/v1/projects/{$key['project_id']}/messages:send";
        $sent = 0;
        foreach ($tokens->chunk(self::PARALLEL) as $chunk) {
            $responses = Http::pool(fn (Pool $pool) => $chunk->map(fn ($row) => $pool->as((string) $row->id)
                ->withToken($access)->timeout(10)->post($url, ['message' => $this->message($row, $title, $body, $route)]))->all());
            foreach ($responses as $id => $response) {
                if (! $response instanceof Response) {
                    Log::warning('PUSH не отправлен: нет связи с Firebase');
                } elseif ($response->successful()) {
                    $sent++;
                } elseif ($response->status() === 404) {
                    // Приложение удалено или больше не зарегистрировано
                    DB::table('push_tokens')->where('id', $id)->delete();
                } else {
                    Log::warning('PUSH не отправлен: ' . $response->status() . ' ' . $response->json('error.message'));
                }
            }
        }

        return $sent;
    }

    private function message(object $row, array $title, array $body, ?string $route): array
    {
        $text = fn (array $value) => ($value[$row->locale] ?? null) ?: $value['ru'];

        return [
            // Приложение присылает идентификатор установки (FID): поле token в Firebase устарело
            'fid' => $row->token,
            'notification' => ['title' => $text($title), 'body' => $text($body)],
            // Канал создаёт приложение
            'android' => ['priority' => 'high', 'notification' => ['channel_id' => 'push']],
            'apns' => ['payload' => ['aps' => ['sound' => 'default']]],
        ] + ($route ? ['data' => ['route' => $route]] : []);
    }

    public function configured(): bool
    {
        return (bool) $this->key();
    }

    private function key(): ?array
    {
        $path = config('services.firebase.credentials');
        if (! $path) {
            return null;
        }
        $path = str_starts_with($path, '/') ? $path : base_path($path);
        $key = is_file($path) ? json_decode(file_get_contents($path), true) : null;
        if (empty($key['project_id']) || empty($key['client_email']) || empty($key['private_key'])) {
            throw new RuntimeException('Файл ключа Firebase не найден или повреждён.');
        }

        return $key;
    }

    /** Токен доступа Google по ключу сервисного аккаунта (действует час) */
    private function accessToken(array $key): string
    {
        return Cache::remember('fcm-token:' . sha1($key['client_email'] . $key['private_key']), 3000, function () use ($key) {
            $encode = fn (string $v) => rtrim(strtr(base64_encode($v), '+/', '-_'), '=');
            $now = time();
            $jwt = $encode(json_encode(['alg' => 'RS256', 'typ' => 'JWT'])) . '.' . $encode(json_encode([
                'iss' => $key['client_email'],
                'scope' => 'https://www.googleapis.com/auth/firebase.messaging',
                'aud' => 'https://oauth2.googleapis.com/token',
                'iat' => $now, 'exp' => $now + 3600,
            ]));
            if (! openssl_sign($jwt, $signature, $key['private_key'], OPENSSL_ALGO_SHA256)) {
                throw new RuntimeException('Не удалось подписать запрос ключом Firebase.');
            }

            return Http::asForm()->timeout(10)->post('https://oauth2.googleapis.com/token', [
                'grant_type' => 'urn:ietf:params:oauth:grant-type:jwt-bearer',
                'assertion' => "$jwt." . $encode($signature),
            ])->throw()->json('access_token');
        });
    }
}
