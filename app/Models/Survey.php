<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Survey extends Model
{
    use HasFactory;

    protected $fillable = [
        'title_ru',
        'title_kz',
    ];

    public function questions()
    {
        return $this->hasMany(SurveyQuestion::class);
    }

    public function myAnswers()
    {
        return $this->hasMany(SurveyAnswer::class)->where('user_id', auth()->id());
    }

    public function getTitleAttribute()
    {
        $lang = request()->get('lang', 'ru');
        return $this->{'title_' . $lang} ?: $this->title_ru;
    }
}