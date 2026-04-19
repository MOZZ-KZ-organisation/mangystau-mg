<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class CanteenItem extends Model
{
    protected $fillable = [
        'canteen_meal_id',
        'title_ru',
        'title_kz',
        'weight'
    ];

    public function getTitleAttribute()
    {
        $lang = request()->get('lang', 'ru');
        return $this->{'title_' . $lang} ?: $this->title_ru;
    }

    public function meal()
    {
        return $this->belongsTo(CanteenMeal::class, 'canteen_meal_id');
    }

    public function scopeForMeal($query)
    {
        if (request()->has('canteen_meal_id') && $mealId = request('canteen_meal_id')) {
            $query->where('canteen_meal_id', $mealId);
        }
    }
}