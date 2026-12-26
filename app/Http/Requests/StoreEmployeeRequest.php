<?php

namespace App\Http\Requests;

use App\Models\EmployeeRequest;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StoreEmployeeRequest extends FormRequest
{
    public function rules(): array
    {
        return [
            'client_key' => 'required|string|max:64',
            'type' => ['required', Rule::in(array_keys(EmployeeRequest::TYPES))],
            'certificate_type' => [
                'exclude_unless:type,certificate', 'required', Rule::in(array_keys(EmployeeRequest::CERTIFICATES)),
            ],
            'start_date' => 'exclude_if:type,certificate|required|date_format:Y-m-d|after_or_equal:today',
            'end_date' => 'exclude_if:type,certificate|required|date_format:Y-m-d|after_or_equal:start_date',
            'comment' => 'nullable|string|max:1000',
        ];
    }
}
