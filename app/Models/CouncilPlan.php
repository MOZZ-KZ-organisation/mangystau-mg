<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class CouncilPlan extends Model
{
    use HasFactory;

    protected $fillable = [
        'title_ru',
        'title_kz',
        'description_ru',
        'description_kz',
        'date',
        'phone',
    ];

    protected $casts = [
        'date' => 'date',
    ];

    private function lang()
    {
        return request()->get('lang', 'ru');
    }

    public function getTitleAttribute()
    {
        $lang = $this->lang();
        return $this->{'title_' . $lang} ?: $this->title_ru;
    }

    public function getDescriptionAttribute()
    {
        $lang = $this->lang();
        return $this->{'description_' . $lang} ?: $this->description_ru;
    }
}