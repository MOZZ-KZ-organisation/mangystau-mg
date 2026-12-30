<?php

namespace App\Console\Commands;

use App\Models\User;
use App\Support\Integrations\Push;
use Illuminate\Console\Command;

class PushTest extends Command
{
    protected $signature = 'push:test {employee_number}';

    protected $description = 'Отправить проверочный push сотруднику по табельному номеру';

    public function handle(Push $push): int
    {
        $user = User::where('employee_number', $this->argument('employee_number'))->first();
        if (! $user) {
            $this->error('Сотрудник не найден');

            return self::FAILURE;
        }
        $count = $push->send($user->id, 'Проверка', 'Проверочное уведомление');
        $this->info($push->configured()
            ? "Отправлено на телефонов: $count"
            : "Ключ Firebase не настроен, записано в лог. Телефонов: $count");

        return self::SUCCESS;
    }
}
