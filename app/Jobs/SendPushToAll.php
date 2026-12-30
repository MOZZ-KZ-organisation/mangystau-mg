<?php

namespace App\Jobs;

use App\Support\Integrations\Push;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;
use Illuminate\Support\Facades\DB;

/** Рассылка всем зарегистрированным телефонам. Выполняется обработчиком очереди */
class SendPushToAll implements ShouldQueue
{
    use Queueable;

    public function __construct(private string $title, private string $body) {}

    public function handle(Push $push): void
    {
        foreach (DB::table('push_tokens')->distinct()->pluck('user_id') as $userId) {
            $push->send($userId, $this->title, $this->body);
        }
    }
}
