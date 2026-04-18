<?php

namespace App\Models;

use Carbon\Carbon;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Storage;

class Discount extends Model
{
    use HasFactory;

    protected $fillable = [
        'title_ru',
        'title_kz',
        'note_ru',
        'note_kz',
        'category',
        'address',
        'cities',
        'is_online',
        'is_offline',
        'promo_code',
        'daily_start',
        'daily_end',
        'ends_at',
    ];

    protected $casts = [
        'is_online' => 'boolean',
        'is_offline' => 'boolean',
        'ends_at' => 'date',
    ];

    public function getTitleAttribute()
    {
        $lang = request()->get('lang', 'ru');
        return $this->{'title_' . $lang} ?: $this->title_ru;
    }

    public function getNoteAttribute()
    {
        $lang = request()->get('lang', 'ru');
        return $this->{'note_' . $lang} ?: $this->note_ru;
    }

    public function scopeActive($query)
    {
        return $query->where(function ($q) {
            $q->whereNull('ends_at')
              ->orWhere('ends_at', '>=', now());
        });
    }
}