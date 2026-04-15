<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class UpdateProfileRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'name' => 'sometimes|required|string|min:2|max:50',
            'employee_number' => 'sometimes|string|unique:users|max:50',
            'phone' => 'sometimes|string|min:10|max:15|unique:users',
            'subdivision_id' => 'sometimes|exists:subdivisions,id',
            'email' => 'sometimes|required|string|email|max:30|unique:users,email,' . $this->user()->id,
            'birth_date' => 'sometimes|date|before:today',
        ];
    }
}
