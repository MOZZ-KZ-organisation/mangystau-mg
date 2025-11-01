<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class CouncilPlan extends Model
{
    use HasFactory;
    protected $fillable = [
        'title',
        'description',
        'date',
        'phone',
    ];

    protected $casts = [
        'date' => 'date',
    ];
}
