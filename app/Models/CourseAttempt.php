<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class CourseAttempt extends Model
{
    public const UPDATED_AT = null;

    protected $guarded = [];
    protected $casts = [
        'correct' => 'integer', 'total' => 'integer', 'is_passed' => 'boolean', 'expires_at' => 'datetime', 'created_at' => 'datetime',
    ];
}
