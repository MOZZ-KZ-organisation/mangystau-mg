<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class SurveyQuestionOption extends Model
{
    use HasFactory;
    protected $fillable=['survey_question_id','text'];
    
    public function scopeForSurveyQuestion($query)
    {
        if (request()->has('survey_question_id') && $id = request('survey_question_id')) {
            $query->where('survey_question_id', $id);
        }
    }
}
