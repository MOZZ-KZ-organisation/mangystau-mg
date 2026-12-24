<?php

namespace App\Support;

use Illuminate\Support\Facades\Log;

/**
 * Отправка SMS. Провайдер ещё не выбран: есть только драйвер log для разработки.
 */
class Sms
{
    public static function available(): bool
    {
        // В лог на боевом сервере коды писать нельзя
        return config('services.sms.driver') === 'log' && ! app()->isProduction();
    }

    public static function send(string $phone, string $text): void
    {
        Log::info("SMS $phone: $text");
    }
}
