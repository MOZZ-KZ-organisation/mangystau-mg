<?php

namespace App\Support;

use Carbon\CarbonImmutable;
use SodiumException;

/**
 * QR-пропуск и талон, которые терминал проверяет без связи с сервером.
 *
 * Код: «вид.сотрудник.начало.конец.ключ телефона.подпись сервера.время.подпись телефона».
 * Сервер подписывает часть до своей подписи, телефон — всё, что стоит перед его подписью.
 * Закрытый ключ не покидает телефон, поэтому снимок чужого экрана устаревает за минуту.
 */
class QrCode
{
    public const PASS = 'P1';
    public const MEAL = 'M1';
    /** Талон по тестовому графику: настоящий обед по нему не выдаётся */
    public const DEMO_MEAL = 'D1';

    /** Столько дней телефон может работать без связи с сервером */
    public const DAYS = 7;

    /** На сколько секунд могут расходиться часы телефона и терминала */
    public const MAX_AGE = 60;

    private const PATTERN = '/^((?:P1|M1|D1)\.(\d{1,19})\.(\d{1,10})\.(\d{1,10})\.([\w-]{43}))\.([\w-]{86})\.(\d{1,10})\.([\w-]{86})$/D';

    /** Часть кода, подписанная сервером; остальное добавляет телефон */
    public static function issue(string $kind, int $userId, int $from, int $to, string $deviceKey): string
    {
        $body = implode('.', [$kind, $userId, $from, $to, $deviceKey]);

        return $body . '.' . self::encode(sodium_crypto_sign_detached($body, sodium_crypto_sign_secretkey(self::keyPair())));
    }

    /** Открытый ключ для терминалов: с ним можно проверять коды, но не выпускать */
    public static function publicKey(): string
    {
        return self::encode(sodium_crypto_sign_publickey(self::keyPair()));
    }

    /** @return array{kind: string, user_id: int, from: int, to: int, device_key: string}|null null — код не принимается */
    public static function verify(string $code, string $publicKey, int $now): ?array
    {
        if (! preg_match(self::PATTERN, $code, $m)) {
            return null;
        }
        [, $body, $userId, $from, $to, $deviceKey, $signature, $time, $deviceSignature] = $m;

        try {
            $isGenuine = sodium_crypto_sign_verify_detached(self::decode($signature), $body, self::decode($publicKey))
                && sodium_crypto_sign_verify_detached(self::decode($deviceSignature), "$body.$signature.$time", self::decode($deviceKey));
        } catch (SodiumException) {
            return null;
        }
        $isCurrent = abs($now - (int) $time) <= self::MAX_AGE
            && $now >= (int) $from - self::MAX_AGE && $now < (int) $to;

        return $isGenuine && $isCurrent
            ? ['kind' => substr($body, 0, 2), 'user_id' => (int) $userId, 'from' => (int) $from, 'to' => (int) $to, 'device_key' => $deviceKey]
            : null;
    }

    /** Дата смены, к которой относится талон: он начинается вместе со сменой */
    public static function shiftDate(int $from): string
    {
        return CarbonImmutable::createFromTimestamp($from, config('app.timezone'))->toDateString();
    }

    public static function isKey(string $value): bool
    {
        try {
            return strlen(self::decode($value)) === SODIUM_CRYPTO_SIGN_PUBLICKEYBYTES;
        } catch (SodiumException) {
            return false;
        }
    }

    /** Ключ получаем из APP_KEY, чтобы не хранить ещё один секрет. При смене APP_KEY терминалам нужен новый открытый ключ */
    private static function keyPair(): string
    {
        return sodium_crypto_sign_seed_keypair(hash_hkdf('sha256', app('encrypter')->getKey(), 32, 'qr-signing'));
    }

    private static function encode(string $value): string
    {
        return sodium_bin2base64($value, SODIUM_BASE64_VARIANT_URLSAFE_NO_PADDING);
    }

    private static function decode(string $value): string
    {
        return sodium_base642bin($value, SODIUM_BASE64_VARIANT_URLSAFE_NO_PADDING);
    }
}
