<?php

namespace App\Console\Commands;

use App\Models\Consent;
use App\Models\ScannerGrant;
use App\Models\SmsCode;
use App\Models\User;
use App\Models\UserDevice;
use App\Models\WorkDay;
use Carbon\CarbonImmutable;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;
use TCG\Voyager\Models\Role;

class DemoEmployee extends Command
{
    private const CODE_MINUTES = 15;
    private const SHIFT_DAYS = 7;

    protected $signature = 'employee:demo {employee_number : Свободный табельный номер}
        {--remove : Удалить тестового сотрудника}';
    protected $description = 'Тестовый сотрудник со сменами на неделю и одноразовым кодом для входа';

    public function handle(): int
    {
        $number = (string) $this->argument('employee_number');
        // 12 цифр при входе считаются ИИН
        if (! preg_match('/^\d{1,11}$/', $number)) {
            $this->error('Табельный номер — от 1 до 11 цифр');

            return self::FAILURE;
        }

        // По этому адресу отличаем тестового сотрудника от настоящего
        $email = "demo-$number@example.invalid";
        $user = User::where('employee_number', $number)->first();
        if ($user && $user->email !== $email) {
            $this->error('Этот номер занят настоящим сотрудником, ничего не изменено');

            return self::FAILURE;
        }

        if ($this->option('remove')) {
            if (! $user) {
                $this->error('Тестовый сотрудник не найден');

                return self::FAILURE;
            }
            DB::transaction(fn () => $this->remove($user));
            $this->info('Тестовый сотрудник удалён');

            return self::SUCCESS;
        }

        $code = (string) random_int(100000, 999999);
        DB::transaction(function () use ($user, $number, $email, $code) {
            $user ??= User::create([
                'name' => 'Тестовый Сотрудник',
                'employee_number' => $number,
                'email' => $email,
                'password' => Str::random(40),
                'role_id' => Role::where('name', 'user')->firstOrFail()->id,
            ]);
            $this->addShifts($user);
            SmsCode::updateOrCreate(['user_id' => $user->id], [
                'code_hash' => Hash::make($code), 'attempts' => 0, 'expires_at' => now()->addMinutes(self::CODE_MINUTES),
            ]);
        });
        $this->info("Тестовый сотрудник $number готов. Код для входа: $code, действует " . self::CODE_MINUTES . ' минут, один раз');

        return self::SUCCESS;
    }

    /** Смены без пометки is_demo: по тестовому талону столовая обед не выдаёт */
    private function addShifts(User $user): void
    {
        for ($i = 0; $i < self::SHIFT_DAYS; $i++) {
            // Без времени смена идёт весь день, и талон можно проверить в любой час
            WorkDay::insertOrIgnore([
                'user_id' => $user->id,
                'date' => CarbonImmutable::today()->addDays($i)->toDateString(),
                'type' => 'day',
                'planned_hours' => 11,
                'created_at' => now(),
                'updated_at' => now(),
            ]);
        }
    }

    private function remove(User $user): void
    {
        UserDevice::where('user_id', $user->id)->get()->each->revoke();
        $user->tokens()->delete();
        SmsCode::where('user_id', $user->id)->delete();
        Consent::where('user_id', $user->id)->delete();
        ScannerGrant::where('user_id', $user->id)->delete();
        // График и заявки удаляет сама база
        $user->delete();
    }
}
