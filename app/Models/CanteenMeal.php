<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class CanteenMeal extends Model
{
    protected $fillable = ['date','type','meal_info'];
    protected $casts = ['date'=>'date'];

    public function items()
    {
        return $this->hasMany(CanteenItem::class);
    }

    protected static function booted()
    {
        static::saving(function ($meal) {
            $date = $meal->date instanceof \Carbon\Carbon
                ? $meal->date->format('d.m.Y')
                : \Carbon\Carbon::parse($meal->date)->format('d.m.Y');
            $type = match($meal->type) {
                'breakfast' => 'Завтрак',
                'lunch'     => 'Обед',
                'dinner'    => 'Ужин',
            };
            $meal->meal_info = "{$date} — {$type}";
        });
    }
}
