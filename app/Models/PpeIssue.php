<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Collection;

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

    /** Что сейчас у сотрудника; сначала то, что скоро менять */
    public static function listFor(int $userId): Collection
    {
        return self::with('type')->open()->where('user_id', $userId)
            ->orderByRaw('replace_at is null')->orderBy('replace_at')->orderBy('id')->get()
            ->map(fn (self $issue) => [
                'id' => $issue->id,
                'name_ru' => $issue->type->name_ru,
                'name_kz' => $issue->type->name_kz,
                'size' => $issue->size,
                'quantity' => $issue->quantity,
                'issued_at' => $issue->issued_at->toDateString(),
                'replace_at' => $issue->replace_at?->toDateString(),
            ]);
    }
}
