<?php

namespace App\Http\Controllers;

use App\Models\ShiftCheckIn;
use App\Models\WorkDay;
use Carbon\CarbonImmutable;
use Illuminate\Http\Request;

class ShiftCheckInController extends Controller
{
    /** На столько дней вперёд телефон знает смены без связи */
    private const DAYS = 14;

    /** Отметки, которые дольше лежали на телефоне, не принимаем */
    private const MAX_AGE_DAYS = 31;

    /** Ближайшие смены и последние отметки: сотрудник видит только свои */
    public function index(Request $request)
    {
        $today = CarbonImmutable::today();
        $shifts = WorkDay::where('user_id', $request->user()->id)->whereIn('type', WorkDay::SHIFTS)
            ->where('date', '>=', $today->subDay()->toDateString())
            ->where('date', '<', $today->addDays(self::DAYS)->toDateString())
            ->orderBy('date')->get();
        $checkIns = ShiftCheckIn::where('user_id', $request->user()->id)
            ->where('date', '>=', $today->subDays(self::MAX_AGE_DAYS)->toDateString())->orderBy('date')->get();

        return response()->json(['data' => [
            'shifts' => $shifts->map(fn (WorkDay $day) => [
                'date' => $day->date->toDateString(),
                'opens_at' => $day->checkInOpensAt()->toIso8601String(),
                'starts_at' => $day->starts_at ? $day->period()[0]->toIso8601String() : null,
                'ends_at' => $day->period()[1]->toIso8601String(),
            ]),
            'check_ins' => $checkIns->map(fn (ShiftCheckIn $checkIn) => $this->present($checkIn)),
        ]]);
    }

    public function store(Request $request)
    {
        // Не время нажатия, а сколько секунд прошло: часы телефона могут быть сбиты
        $data = $request->validate(['seconds_ago' => 'required|integer|min:0|max:' . self::MAX_AGE_DAYS * 86400]);
        $time = CarbonImmutable::now()->startOfSecond()->subSeconds((int) $data['seconds_ago']);
        $userId = $request->user()->id;
        $shift = WorkDay::shiftAt($userId, $time);

        // Повторная отправка из очереди и второе нажатие не меняют первую отметку
        $checkIn = ShiftCheckIn::firstOrCreate(
            ['user_id' => $userId, 'date' => ($shift?->date ?? $time)->toDateString()],
            [
                'checked_in_at' => $time,
                'shift_starts_at' => $shift?->starts_at ? $shift->period()[0] : null,
                'is_planned' => (bool) $shift,
            ]
        );

        return response()->json(['data' => $this->present($checkIn)], $checkIn->wasRecentlyCreated ? 201 : 200);
    }

    private function present(ShiftCheckIn $checkIn): array
    {
        return ['date' => $checkIn->date, 'checked_in_at' => $checkIn->checked_in_at->toIso8601String()];
    }
}
