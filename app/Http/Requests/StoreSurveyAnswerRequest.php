<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class StoreSurveyAnswerRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'survey_id'=>'required|exists:surveys,id',
            'answers'=>'required|array',
            'answers.*.question_id'=>'required|exists:survey_questions,id',
            'answers.*.option_id'=>'nullable|exists:survey_question_options,id',
            'answers.*.text_answer'=>'nullable|string',
            'answers.*.rating_answer'=>'nullable|integer|min:1|max:5',
        ];
    }
}
