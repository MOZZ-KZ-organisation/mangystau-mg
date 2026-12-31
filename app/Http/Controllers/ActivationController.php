<?php

namespace App\Http\Controllers;

use App\Models\Consent;
use App\Models\SmsCode;
use App\Models\User;
use App\Models\UserDevice;
use App\Support\Audit;
use App\Support\Sms;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;

class ActivationController extends Controller
{
    private const MAX_ATTEMPTS = 5;

    public function start(Request $request)
    {
        abort_unless(Sms::available(), 503, 'Отправка SMS не настроена.');
        $request->validate(['identifier' => 'required|string|max:20']);

        $user = $this->find($request->identifier);
        $code = $user ? Sms::codeFor($user) : null;
        if ($code) {
            SmsCode::updateOrCreate(['user_id' => $user->id], [
                'code_hash' => Hash::make($code), 'attempts' => 0, 'expires_at' => now()->addMinutes(5),
            ]);
            Sms::send($user, $code);
        }

        // Ответ одинаковый, чтобы нельзя было проверить, есть ли такой сотрудник
        return response()->json(['message' => 'Если сотрудник найден, код отправлен по SMS.']);
    }

    public function confirm(Request $request)
    {
        abort_unless(Sms::available(), 503, 'Отправка SMS не настроена.');
        $data = $request->validate([
            'identifier' => 'required|string|max:20',
            'code' => 'required|digits:6',
            'pin' => 'required|digits:4',
            'consent' => 'accepted',
        ]);

        $user = $this->find($data['identifier']);
        $sms = $user ? SmsCode::where('user_id', $user->id)->where('expires_at', '>', now())->first() : null;
        if (! $sms || $sms->attempts >= self::MAX_ATTEMPTS || ! Hash::check($data['code'], $sms->code_hash)) {
            $sms?->increment('attempts');
            Audit::write('login_failed', null, ['method' => 'activation'], $user?->id);

            return response()->json(['message' => 'Неверный код или код истек.'], 400);
        }
        $sms->delete();

        Consent::create([
            'user_id' => $user->id, 'version' => config('services.sms.consent_version'),
            'ip' => $request->ip(), 'accepted_at' => now(),
        ]);

        $secret = Str::random(64);
        $device = UserDevice::create([
            'id' => (string) Str::uuid(), 'user_id' => $user->id,
            'secret_hash' => hash('sha256', $secret), 'pin_hash' => Hash::make($data['pin']),
        ]);

        return $this->signIn($user, $device, 'activation', ['device_id' => $device->id, 'device_secret' => $secret]);
    }

    public function pinLogin(Request $request)
    {
        $data = $request->validate([
            'device_id' => 'required|uuid',
            'device_secret' => 'required|string',
            'pin' => 'required|digits:4',
        ]);

        $device = UserDevice::find($data['device_id']);
        // Без секрета устройства чужой PIN не подобрать и устройство не заблокировать
        if (! $device || ! hash_equals($device->secret_hash, hash('sha256', $data['device_secret']))) {
            return response()->json(['message' => 'ACTIVATION_REQUIRED'], 401);
        }

        if (! Hash::check($data['pin'], $device->pin_hash)) {
            $device->increment('attempts');
            Audit::write('login_failed', null, ['method' => 'pin'], $device->user_id);
            if ($device->attempts >= self::MAX_ATTEMPTS) {
                $device->revoke();

                return response()->json(['message' => 'ACTIVATION_REQUIRED'], 401);
            }

            return response()->json([
                'message' => 'Неверный PIN.',
                'attempts_left' => self::MAX_ATTEMPTS - $device->attempts,
            ], 400);
        }
        $device->update(['attempts' => 0]);

        $user = User::find($device->user_id);
        if (! $user || $user->access_blocked_at) {
            return response()->json(['message' => 'ACTIVATION_REQUIRED'], 401);
        }

        return $this->signIn($user, $device, 'pin');
    }

    private function signIn(User $user, UserDevice $device, string $method, array $extra = [])
    {
        Audit::write('login', null, ['method' => $method], $user->id);

        return response()->json(['token' => $device->issueToken($user)] + $extra);
    }

    private function find(string $identifier): ?User
    {
        // ИИН — 12 цифр, всё остальное считаем табельным номером
        $column = preg_match('/^\d{12}$/', $identifier) ? 'iin' : 'employee_number';
        $users = User::where($column, $identifier)->whereNull('access_blocked_at')->limit(2)->get();

        // При дублях не угадываем, кому отправлять код
        return $users->count() === 1 ? $users->first() : null;
    }
}
