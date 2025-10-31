<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class JobResponseRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'job_vacancy_id' => 'required|exists:job_vacancies,id',
            'message' => 'nullable|string|max:1000',
        ];
    }
}
