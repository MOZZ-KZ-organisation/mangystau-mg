<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Alert extends Model
{
    protected $fillable = [
        'title_ru',
        'title_kz',
        'body_ru',
        'body_kz',
    ];

    public function getTitleAttribute()
    {
        $lang = request()->get('lang', 'ru'); // по умолчанию ru

        return $this->{'title_' . $lang} ?? $this->title_ru;
    }

    public function getBodyAttribute()
    {
        $lang = request()->get('lang', 'ru');

        return $this->{'body_' . $lang} ?? $this->body_ru;
    }
}