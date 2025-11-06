<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class CanteenItem extends Model
{
    protected $fillable = ['canteen_meal_id','title','weight'];

    public function meal()
    {
        return $this->belongsTo(CanteenMeal::class, 'canteen_meal_id');
    }

    public function scopeForMeal($query, $mealId)
    {
        return $query->where('canteen_meal_id', $mealId);
    }
}
