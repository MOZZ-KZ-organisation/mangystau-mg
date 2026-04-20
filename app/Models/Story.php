<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Story extends Model
{
    use HasFactory;

    protected $fillable = [
        'title_ru',
        'title_kz',
        'media_files'
    ];

    protected $casts = [
        'media_files' => 'array',
    ];

    public function getTitleAttribute()
    {
        $lang = request()->get('lang', 'ru');
        return $this->{'title_' . $lang} ?: $this->title_ru;
    }
}