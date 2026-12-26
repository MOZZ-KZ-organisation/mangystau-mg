<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Subdivision extends Model
{
    use HasFactory;
    protected $fillable = ['name_ru', 'name_kz', 'manager_id'];

    public function manager()
    {
        return $this->belongsTo(User::class, 'manager_id');
    }

    public function getNameAttribute()
    {
        $lang = request()->get('lang', 'ru');
        if ($lang === 'kz' && !empty($this->name_kz)) {
            return $this->name_kz;
        }
        return $this->name_ru;
    }
}
