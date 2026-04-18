<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Str;

class Post extends Model
{
    use HasFactory;

    protected $fillable = [
        'title_ru',
        'title_kz',
        'body_ru',
        'body_kz',
        'author',
        'published_at',
    ];

    protected $casts = [
        'published_at' => 'datetime',
    ];

    public function getTitleAttribute()
    {
        $lang = request()->get('lang', 'ru');
        return $this->{'title_' . $lang} ?: $this->title_ru;
    }

    public function getBodyAttribute()
    {
        $lang = request()->get('lang', 'ru');
        return $this->{'body_' . $lang} ?: $this->body_ru;
    }
}
