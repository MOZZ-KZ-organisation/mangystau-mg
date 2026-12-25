<?php

namespace App\Http\Requests;

use App\Models\SurveyQuestionOption;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Validator;

class StoreSurveyAnswerRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'survey_id' => 'required|integer|exists:surveys,id',
            'answers' => 'required|array',
            'answers.*.question_id' => [
                'required', 'integer', 'distinct',
                Rule::exists('survey_questions', 'id')->where('survey_id', $this->integer('survey_id')),
            ],
            'answers.*.option_id' => 'required|integer|exists:survey_question_options,id',
        ];
    }

    public function after(): array
    {
        return [function (Validator $validator) {
            if ($validator->errors()->isNotEmpty()) {
                return;
            }
            $questions = SurveyQuestionOption::whereKey($this->input('answers.*.option_id'))
                ->pluck('survey_question_id', 'id');
            foreach ($this->input('answers') as $i => $answer) {
                if ((int) $questions[$answer['option_id']] !== (int) $answer['question_id']) {
                    $validator->errors()->add("answers.$i.option_id", __('validation.exists'));
                }
            }
        }];
    }
}
