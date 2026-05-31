<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

class MedicalCenter extends Model
{
    protected $fillable = [
        'name',
        'slogan',
        'address',
        'map_url',
        'schedule',
        'phone',
    ];
}