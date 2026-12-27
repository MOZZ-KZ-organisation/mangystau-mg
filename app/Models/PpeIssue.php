<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;

/** Выданное сотруднику средство защиты */
class PpeIssue extends Model
{
    /** За сколько дней предупреждать о замене. Столько же в приложении.
     *  Перчатки меняют каждый месяц: при большем сроке они были бы помечены всегда */
    public const SOON_DAYS = 14;

    protected $guarded = [];
    protected $casts = ['issued_at' => 'date', 'replace_at' => 'date', 'closed_at' => 'date', 'quantity' => 'integer'];

    /** То, что сейчас у сотрудников */
    public function scopeOpen(Builder $query): void
    {
        $query->whereNull('closed_at');
    }

    /** ok, soon или overdue. В день замены ещё не просрочено */
    public function status(): string
    {
        return match (true) {
            ! $this->replace_at => 'ok',
            $this->replace_at->lt(today()) => 'overdue',
            $this->replace_at->lte(today()->addDays(self::SOON_DAYS)) => 'soon',
            default => 'ok',
        };
    }

    public function type()
    {
        return $this->belongsTo(PpeType::class, 'ppe_type_id');
    }

    public function user()
    {
        return $this->belongsTo(User::class);
    }
}
