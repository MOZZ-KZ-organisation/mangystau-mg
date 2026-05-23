<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class CompanyPage extends Model
{
    protected $fillable = [
        'content_ru',
        'content_kz',
        'image',
    ];
}