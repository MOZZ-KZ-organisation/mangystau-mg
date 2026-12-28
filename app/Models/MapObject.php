<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

/** Объект компании на карте */
class MapObject extends Model
{
    /** Приложение показывает неизвестный ему вид как «Другое» */
    public const TYPES = [
        'office' => 'Офис',
        'field' => 'Месторождение',
        'gate' => 'КПП',
        'camp' => 'Вахтовый посёлок',
        'canteen' => 'Столовая',
        'medical' => 'Медпункт',
        'other' => 'Другое',
    ];

    protected $guarded = [];
    protected $casts = ['latitude' => 'float', 'longitude' => 'float', 'is_active' => 'boolean'];
}
