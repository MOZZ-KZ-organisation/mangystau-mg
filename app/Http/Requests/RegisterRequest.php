<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Facades\Hash;

class RegisterRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'name' => 'required|string|min:2|max:50',
            'employee_number' => 'required|string|unique:users|max:50',
            'phone' => 'required|string|min:10|max:15|unique:users',
            'subdivision_id' => 'required|exists:subdivisions,id',
            'email' => 'required|string|email|max:50|unique:users',
            'birth_date' => 'required|date|before:today',
            'password' => 'required|string|min:8|confirmed',
        ];
    }
}
