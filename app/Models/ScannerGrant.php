<?php

namespace App\Models;

use DateTimeInterface;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;

/** Доступ сотрудника к сканеру в приложении: на каком КПП или в какой столовой и до какого времени */
class ScannerGrant extends Model
{
    /** Столько часов сканер работает без связи с сервером, потом стирает список сотрудников */
    public const OFFLINE_HOURS = 24;

    /** Столько дней после снятия доступа принимаем очередь, накопленную до него */
    public const QUEUE_DAYS = 7;

    protected $guarded = [];
    protected $casts = ['starts_at' => 'datetime', 'ends_at' => 'datetime'];

    public function scopeActiveAt(Builder $query, DateTimeInterface $time): void
    {
        $query->where('starts_at', '<=', $time)
            ->where(fn (Builder $q) => $q->whereNull('ends_at')->orWhere('ends_at', '>', $time));
    }

    /** Действующий доступ; null — сканировать в это время было нельзя */
    public static function covering(Terminal $terminal, User $user, DateTimeInterface $time): ?self
    {
        foreach ([$terminal->blocked_at, $user->pass_blocked_at] as $blockedAt) {
            if ($blockedAt && $blockedAt <= $time) {
                return null;
            }
        }

        return self::where('terminal_id', $terminal->id)->where('user_id', $user->id)->activeAt($time)->first();
    }

    public function terminal()
    {
        return $this->belongsTo(Terminal::class);
    }

    public function user()
    {
        return $this->belongsTo(User::class);
    }
}
