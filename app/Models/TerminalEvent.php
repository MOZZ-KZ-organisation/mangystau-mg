<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

/** Проход, обед или предсменный осмотр. Записи только добавляются */
class TerminalEvent extends Model
{
    public const ACCEPTED = 'accepted';
    public const MEAL_USED = 'meal_used';
    public const NO_CLEARANCE = 'no_clearance';

    public const RESULTS = [
        self::ACCEPTED => 'Принят',
        'invalid' => 'Код недействителен',
        'wrong_kind' => 'Не тот код',
        'demo' => 'Тестовый талон',
        'unknown_employee' => 'Нет такого сотрудника',
        'blocked' => 'Пропуск заблокирован',
        'revoked' => 'Телефон отвязан',
        self::MEAL_USED => 'Обед уже выдан',
        self::NO_CLEARANCE => 'Нет допуска к смене',
        'own_code' => 'Сканировал сам себя',
        'no_access' => 'Не было доступа к сканеру',
    ];

    public const UPDATED_AT = null;

    protected $guarded = [];
    protected $casts = ['scanned_at' => 'datetime', 'is_offline' => 'boolean'];

    public static function mealKey(int $userId, string $date): string
    {
        return "$userId:$date";
    }

    public function terminal()
    {
        return $this->belongsTo(Terminal::class);
    }

    public function scanner()
    {
        return $this->belongsTo(User::class, 'scanned_by');
    }

    public function user()
    {
        return $this->belongsTo(User::class);
    }
}
