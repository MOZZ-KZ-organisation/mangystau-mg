<?php

namespace App\Models;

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
}
