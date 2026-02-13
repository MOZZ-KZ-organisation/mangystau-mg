<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class CompanyPerson extends Model
{
    protected $table = 'company_persons';

    protected $fillable = [
        'category',
        'full_name',
        'position_ru',
        'position_kz',
        'photo'
    ];
}