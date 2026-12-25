<?php

namespace App\Http\Requests;

use App\Rules\UniquePhone;
use App\Support\Phone;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Facades\Hash;

class RegisterRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    protected function prepareForValidation(): void
    {
        if (is_string($this->phone)) {
            $this->merge(['phone' => Phone::normalize($this->phone)]);
        }
    }

    public function rules(): array
    {
        return [
            'name' => 'required|string|min:2|max:50',
            'employee_number' => 'required|string|unique:users|max:50',
            'phone' => ['required', 'string', 'regex:' . Phone::PATTERN, new UniquePhone()],
            'subdivision_id' => 'required|exists:subdivisions,id',
            'email' => 'required|string|email|max:50|unique:users',
            'birth_date' => 'required|date|before:today',
            'password' => 'required|string|min:8|confirmed',
        ];
    }
}
