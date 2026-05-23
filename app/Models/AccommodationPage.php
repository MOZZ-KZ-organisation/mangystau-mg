<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class AccommodationPage extends Model
{
    protected $fillable = [
        'title_ru',
        'title_kz',
        'content_ru',
        'content_kz',
    ];

    public function phones()
    {
        return $this->hasMany(AccommodationPhone::class)->orderBy('sort_order');
    }
}