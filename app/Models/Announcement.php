<?php

namespace App\Models;

use App\Jobs\SendPush;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Announcement extends Model
{
    protected $fillable = [
        'title_ru',
        'body_ru',
        'title_kz',
        'body_kz',
    ];

    protected static function booted(): void
    {
        static::created(fn (self $item) => SendPush::toAll(
            ['ru' => 'Новое объявление', 'kz' => 'Жаңа хабарландыру'],
            ['ru' => $item->title_ru, 'kz' => $item->title_kz],
            'announcements',
        ));
    }
}
