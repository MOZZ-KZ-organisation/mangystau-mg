<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

/** Периодический медосмотр сотрудника: когда пройден и до какого дня нужен следующий */
class MedicalExam extends Model
{
    /** За сколько дней предупреждать. Столько же в приложении */
    public const SOON_DAYS = 30;

    protected $guarded = [];
    // Без времени: иначе повторное сохранение той же даты выглядело бы изменением
    protected $casts = ['passed_at' => 'date:Y-m-d', 'due_at' => 'date:Y-m-d'];

    /** ok, soon или overdue. В последний день ещё не просрочено */
    public function status(): string
    {
        return match (true) {
            $this->due_at->lt(today()) => 'overdue',
            $this->due_at->lte(today()->addDays(self::SOON_DAYS)) => 'soon',
            default => 'ok',
        };
    }

    public function user()
    {
        return $this->belongsTo(User::class);
    }

    public function describe(): array
    {
        return ['passed_at' => $this->passed_at?->toDateString(), 'due_at' => $this->due_at->toDateString()];
    }
}
