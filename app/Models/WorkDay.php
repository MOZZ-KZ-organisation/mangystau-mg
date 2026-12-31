<?php

namespace App\Models;

use Carbon\CarbonImmutable;
use Illuminate\Database\Eloquent\Model;

/** День сотрудника: план по графику и факт по табелю */
class WorkDay extends Model
{
    /** Смены; остальные типы — off, vacation, sick, business_trip, absence */
    public const SHIFTS = ['day', 'night'];

    protected $guarded = [];

    protected $casts = [
        'date' => 'date',
        'is_rotation' => 'boolean',
        'is_demo' => 'boolean',
        'planned_hours' => 'float',
        'worked_hours' => 'float',
        'overtime_hours' => 'float',
    ];

    /** За сколько часов до начала смены уже можно отметиться */
    public const EARLY_HOURS = 2;

    public function user()
    {
        return $this->belongsTo(User::class);
    }

    /** Начало и конец смены; без времени в графике — весь день */
    public function period(): array
    {
        $date = CarbonImmutable::parse($this->date->toDateString());
        $from = $this->starts_at ? $date->setTimeFromTimeString($this->starts_at) : $date;
        $to = $this->ends_at ? $date->setTimeFromTimeString($this->ends_at) : $date->addDay();

        return [$from, $to->gt($from) ? $to : $to->addDay()];
    }

    /** Без времени в графике раньше полуночи начинать нечего */
    public function checkInOpensAt(): CarbonImmutable
    {
        return $this->starts_at ? $this->period()[0]->subHours(self::EARLY_HOURS) : $this->period()[0];
    }

    /** Смена, к которой относится отметка в это время. Ночная могла начаться вчера, а завтрашняя — в полночь */
    public static function shiftAt(int $userId, CarbonImmutable $time): ?self
    {
        return self::where('user_id', $userId)->whereIn('type', self::SHIFTS)
            ->where('date', '>=', $time->subDay()->toDateString())->where('date', '<', $time->addDays(2)->toDateString())
            ->orderByDesc('date')->get()
            ->first(fn (self $day) => $day->checkInOpensAt()->lte($time) && $day->period()[1]->gt($time));
    }

    /** День для приложения и киоска */
    public function describe(): array
    {
        $time = fn (?string $value) => $value === null ? null : substr($value, 0, 5);

        return [
            'date' => $this->date->toDateString(),
            'type' => $this->type,
            'is_rotation' => $this->is_rotation,
            'starts_at' => $time($this->starts_at),
            'ends_at' => $time($this->ends_at),
            'planned_hours' => $this->planned_hours,
            'worked_hours' => $this->worked_hours,
            'overtime_hours' => $this->overtime_hours,
        ];
    }
}
