<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class CanteenItem extends Model
{
    protected $fillable = ['canteen_meal_id','title','weight'];
    protected $appends = ['meal_info'];
    public function meal()
    {
        return $this->belongsTo(CanteenMeal::class, 'canteen_meal_id');
    }

    public function getMealInfoAttribute(): ?string
    {
        if (!$this->meal) {
            return null;
        }
        $date = $this->meal->date ? $this->meal->date->format('d.m.Y') : '—';
        $type = match($this->meal->type) {
            'breakfast' => 'Завтрак',
            'lunch'     => 'Обед',
            'dinner'    => 'Ужин',
            default     => $this->meal->type,
        };
        return "{$date} — {$type}";
    }
}
