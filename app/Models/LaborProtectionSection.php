<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class LaborProtectionSection extends Model
{
    protected $fillable = [
        'title_ru',
        'title_kz',
        'description_ru',
        'description_kz'
    ];
}