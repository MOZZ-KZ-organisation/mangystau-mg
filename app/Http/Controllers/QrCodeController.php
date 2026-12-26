<?php

namespace App\Http\Controllers;

use App\Models\UserDevice;
use App\Models\WorkDay;
use App\Support\QrCode;
use Carbon\CarbonImmutable;
use Closure;
use Illuminate\Http\Request;
use Laravel\Sanctum\PersonalAccessToken;

class QrCodeController extends Controller
{
    /** Столько телефон может работать без связи с сервером */
    private const DAYS = 7;

    /** Пропуск и талоны на ближайшие смены для ключа этого телефона */
    public function issue(Request $request)
    {
        // Аккаунт с почтой каждый создаёт себе сам, поэтому пропуск получает только вошедший по табельному номеру и SMS
        $token = $request->user()->currentAccessToken();
        if (! $token instanceof PersonalAccessToken || ! UserDevice::ofToken($token)) {
            return response()->json(['message' => 'EMPLOYEE_LOGIN_REQUIRED'], 403);
        }
        $data = $request->validate(['device_key' => ['bail', 'required', 'string', 'size:43',
            fn (string $name, string $value, Closure $fail) => QrCode::isKey($value) || $fail('Неверный ключ телефона.')]]);

        $user = $request->user();
        $key = $data['device_key'];
        $now = CarbonImmutable::now();
        $until = $now->addDays(self::DAYS);

        // Вчерашняя ночная смена ещё может идти
        $meals = WorkDay::where('user_id', $user->id)->whereIn('type', WorkDay::SHIFTS)
            ->where('date', '>=', $now->subDay()->toDateString())
            ->where('date', '<', $until->toDateString())
            ->orderBy('date')->get()
            ->map(fn (WorkDay $day) => [$day, ...$this->period($day)])
            ->filter(fn (array $shift) => $shift[2]->gt($now))
            ->map(fn (array $shift) => [
                'date' => $shift[0]->date->toDateString(),
                'is_demo' => $shift[0]->is_demo,
            ] + $this->code($shift[0]->is_demo ? QrCode::DEMO_MEAL : QrCode::MEAL, $user->id, $shift[1], $shift[2], $key))
            ->values();

        return response()->json(['data' => [
            'server_time' => $now->getTimestamp(),
            'employee' => ['name' => $user->name, 'employee_number' => $user->employee_number],
            'pass' => $this->code(QrCode::PASS, $user->id, $now, $until, $key),
            'meals' => $meals,
        ]]);
    }

    /** Начало и конец смены; без времени в графике — весь день */
    private function period(WorkDay $day): array
    {
        $date = CarbonImmutable::parse($day->date->toDateString());
        $from = $day->starts_at ? $date->setTimeFromTimeString($day->starts_at) : $date;
        $to = $day->ends_at ? $date->setTimeFromTimeString($day->ends_at) : $date->addDay();

        return [$from, $to->gt($from) ? $to : $to->addDay()];
    }

    private function code(string $kind, int $userId, CarbonImmutable $from, CarbonImmutable $to, string $key): array
    {
        return [
            'code' => QrCode::issue($kind, $userId, $from->getTimestamp(), $to->getTimestamp(), $key),
            'valid_from' => $from->getTimestamp(),
            'valid_to' => $to->getTimestamp(),
        ];
    }
}
