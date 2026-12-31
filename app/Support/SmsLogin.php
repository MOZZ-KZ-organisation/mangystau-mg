<?php

namespace App\Support;

use App\Models\Consent;
use App\Models\SmsCode;
use App\Models\User;
use Illuminate\Support\Facades\Hash;

/** Подтверждение личности по табельному номеру или ИИН и коду из SMS (раздел 6 ТЗ). Общее для приложения и кабинета */
class SmsLogin
{
    private const MAX_ATTEMPTS = 5;

    /** Не сообщает, найден ли сотрудник: ответ должен быть одинаковым */
    public static function sendCode(string $identifier): void
    {
        $user = self::find($identifier);
        $code = $user ? Sms::codeFor($user) : null;
        if ($code) {
            SmsCode::updateOrCreate(['user_id' => $user->id], [
                'code_hash' => Hash::make($code), 'attempts' => 0, 'expires_at' => now()->addMinutes(5),
            ]);
            Sms::send($user, $code);
        }
    }

    /** Сотрудник, если код верный. Код действует один раз */
    public static function check(string $identifier, string $code, string $method): ?User
    {
        $user = self::find($identifier);
        $sms = $user ? SmsCode::where('user_id', $user->id)->where('expires_at', '>', now())->first() : null;
        if (! $sms || $sms->attempts >= self::MAX_ATTEMPTS || ! Hash::check($code, $sms->code_hash)) {
            $sms?->increment('attempts');
            Audit::write('login_failed', null, ['method' => $method], $user?->id);

            return null;
        }
        $sms->delete();

        return $user;
    }

    public static function saveConsent(User $user): void
    {
        Consent::create([
            'user_id' => $user->id, 'version' => config('services.sms.consent_version'),
            'ip' => request()->ip(), 'accepted_at' => now(),
        ]);
    }

    private static function find(string $identifier): ?User
    {
        // ИИН — 12 цифр, всё остальное считаем табельным номером
        $column = preg_match('/^\d{12}$/', $identifier) ? 'iin' : 'employee_number';
        $users = User::where($column, $identifier)->whereNull('access_blocked_at')->limit(2)->get();

        // При дублях не угадываем, кому отправлять код
        return $users->count() === 1 ? $users->first() : null;
    }
}
