<?php

namespace App\Support\Integrations;

use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;

/** Отправка push. До подключения Firebase сообщения только пишутся в лог */
class Push
{
    /** Возвращает число телефонов, которым ушло бы сообщение */
    public function send(int $userId, string $title, string $body): int
    {
        $count = DB::table('push_tokens')->where('user_id', $userId)->count();
        Log::info("PUSH (заглушка) user=$userId devices=$count: $title — $body");

        return $count;
    }
}
