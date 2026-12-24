<?php

namespace App\Support;

use App\Models\User;
use Illuminate\Support\Facades\Log;

/**
 * Отправка SMS. Провайдер ещё не выбран: есть log для разработки и временная
 * заглушка stub с постоянным кодом для перечисленных тестовых учётных записей.
 */
class Sms
{
    public static function available(): bool
    {
        if (config('services.sms.driver') === 'stub') {
            return (bool) preg_match('/^\d{6}$/', (string) config('services.sms.stub_code'));
        }

        // В лог на боевом сервере коды писать нельзя
        return config('services.sms.driver') === 'log' && ! app()->isProduction();
    }

    /** Код для пользователя или null, если отправить ему нечего */
    public static function codeFor(User $user): ?string
    {
        if (config('services.sms.driver') === 'stub') {
            return self::isTestUser($user) ? (string) config('services.sms.stub_code') : null;
        }

        return $user->phone ? (string) random_int(100000, 999999) : null;
    }

    public static function send(User $user, string $code): void
    {
        // Заглушка ничего не отправляет
        if (config('services.sms.driver') === 'log') {
            Log::info("SMS {$user->phone}: Код активации: $code");
        }
    }

    private static function isTestUser(User $user): bool
    {
        $ids = array_filter(array_map('trim', explode(',', (string) config('services.sms.stub_users'))));

        // Служебные учётные записи через постоянный код не открываются
        return in_array((string) $user->id, $ids, true)
            && $user->role?->name === 'user'
            && ! $user->roles()->exists();
    }
}
