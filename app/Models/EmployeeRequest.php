<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;

/** Заявка сотрудника: отпуск, отгул или справка */
class EmployeeRequest extends Model
{
    public const TYPES = ['vacation' => 'Отпуск', 'day_off' => 'Отгул', 'certificate' => 'Справка'];
    public const CERTIFICATES = ['employment' => 'С места работы', 'income' => 'О доходах', 'experience' => 'О стаже'];
    public const STATUSES = [
        'pending' => 'На согласовании', 'approved' => 'Одобрена', 'rejected' => 'Отклонена', 'cancelled' => 'Отозвана',
    ];

    protected $guarded = [];

    protected $casts = ['start_date' => 'date', 'end_date' => 'date', 'decided_at' => 'datetime'];

    public function user()
    {
        return $this->belongsTo(User::class);
    }

    public function decider()
    {
        return $this->belongsTo(User::class, 'decided_by');
    }

    /** Заявки тех, у кого этот сотрудник сейчас руководитель */
    public function scopeManagedBy(Builder $query, User $manager): void
    {
        $query->whereHas('user', fn (Builder $user) => $user->managedBy($manager));
    }
}
