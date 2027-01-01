<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

/** Строка журнала обменов. Сами данные здесь не храним, только номер записи */
class ExchangeRecord extends Model
{
    public const SYSTEMS = ['erp' => 'ERP'];
    public const STATUSES = ['waiting' => 'Ждёт отправки', 'sent' => 'Передано', 'failed' => 'Ошибка'];

    /** Вид записи: название и откуда она взята */
    public const KINDS = [
        'request' => ['Заявка', EmployeeRequest::class],
        'request_result' => ['Решение по заявке', EmployeeRequest::class],
        'check_in' => ['Начало смены', ShiftCheckIn::class],
        'contacts' => ['Новые контакты', ContactChange::class],
    ];

    protected $guarded = [];
    protected $casts = ['next_attempt_at' => 'datetime', 'sent_at' => 'datetime'];

    public function subject(): ?Model
    {
        return self::KINDS[$this->kind][1]::with('user')->find($this->subject_id);
    }

    /** Ошибка или неудачные попытки: сотруднику ИТ-службы стоит посмотреть */
    public function canRetry(): bool
    {
        return $this->status === 'failed' || ($this->status === 'waiting' && $this->attempts > 0);
    }
}
