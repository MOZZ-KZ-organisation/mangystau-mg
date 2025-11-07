<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class SurveyQuestion extends Model
{
    use HasFactory;
    protected $fillable=['survey_id','text'];

    public function options() {
        return $this->hasMany(SurveyQuestionOption::class,'survey_question_id');
    }

    public function scopeForSurvey($query)
    {
        if (request()->has('survey_id') && $id = request('survey_id')) {
            $query->where('survey_id', $id);
        }
    }
}
