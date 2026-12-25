<?php

namespace App\Support;

/** Телефоны хранятся в одном виде: 77001234567 */
class Phone
{
    public const PATTERN = '/^7\d{10}$/';

    /** Номер, который не удалось распознать, возвращается без изменений */
    public static function normalize(?string $phone): ?string
    {
        $digits = preg_replace('/\D/', '', (string) $phone);
        if (preg_match('/^[78]\d{10}$/', $digits)) {
            return '7' . substr($digits, 1);
        }

        return preg_match('/^7\d{9}$/', $digits) ? '7' . $digits : $phone;
    }

    /**
     * Старые версии приложения обрезают последнюю цифру номера 77001234567 и
     * присылают его, даже если сотрудник менял только почту.
     */
    public static function isCutCopy(?string $sent, ?string $stored): bool
    {
        $digits = preg_replace('/\D/', '', (string) $sent);

        return strlen($digits) === 10
            && preg_match(self::PATTERN, (string) $stored)
            && str_starts_with($stored, $digits);
    }

    /** Виды, в которых тот же номер мог быть записан раньше */
    public static function variants(string $phone): array
    {
        $local = substr($phone, 1);

        return [$phone, $local, '8' . $local, '+7' . $local];
    }
}
