<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class CouncilMember extends Model
{
    use HasFactory;

    protected $fillable = [
        'name',
        'position_ru',
        'position_kz',
        'image',
        'contacts',
        'type',
    ];

    public function getPositionAttribute()
    {
        $lang = request()->get('lang', 'ru');
        return $this->{'position_' . $lang} ?: $this->position_ru;
    }

    public function getImageUrlAttribute()
    {
        return $this->image ? url(asset('storage/' . $this->image)) : null;
    }
}