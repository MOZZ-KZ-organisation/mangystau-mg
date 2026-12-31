<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

/** Отметка сотрудника о начале смены. Одна на смену, действует первая */
class ShiftCheckIn extends Model
{
    protected $guarded = [];
    // date остаётся строкой «2027-01-11»: по ней ищем
    protected $casts = ['checked_in_at' => 'datetime', 'shift_starts_at' => 'datetime', 'is_planned' => 'boolean'];

    /** На сколько минут позже начала. null — вовремя или в графике нет времени */
    public function lateMinutes(): ?int
    {
        if (! $this->shift_starts_at) {
            return null;
        }
        $minutes = intdiv($this->checked_in_at->getTimestamp() - $this->shift_starts_at->getTimestamp(), 60);

        return $minutes > 0 ? $minutes : null;
    }

    /** Отметка пришла позже, чем её поставили: у телефона не было связи */
    public function wasOffline(): bool
    {
        return $this->created_at->getTimestamp() - $this->checked_in_at->getTimestamp() >= 60;
    }

    public function user()
    {
        return $this->belongsTo(User::class);
    }
}
