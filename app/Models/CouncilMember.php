<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class CouncilMember extends Model
{
    use HasFactory;

    protected $fillable = [
        'user_id',
        'position_ru',
        'position_kz',
    ];

    public function user()
    {
        return $this->belongsTo(User::class);
    }

    public function getPositionAttribute()
    {
        $lang = request()->get('lang', 'ru');
        return $this->{'position_' . $lang} ?: $this->position_ru;
    }
}