<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class CanteenMeal extends Model
{
    protected $fillable = ['date','type'];
    protected $casts = ['date'=>'date'];

    public function items()
    {
        return $this->hasMany(CanteenItem::class);
    }
}
