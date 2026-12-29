<?php

namespace App\Console\Commands;

use App\Models\User;
use Illuminate\Console\Command;

class ResetSecondFactor extends Command
{
    protected $signature = 'admin:2fa-reset {email}';

    protected $description = 'Сбросить второй фактор, если телефон с аутентификатором утерян';

    public function handle(): int
    {
        $user = User::where('email', $this->argument('email'))->first();
        if (! $user) {
            $this->error('Пользователь не найден');

            return self::FAILURE;
        }
        $user->forceFill(['two_factor_secret' => null])->save();
        $this->info('Сброшено. При следующем входе будет выдан новый ключ.');

        return self::SUCCESS;
    }
}
