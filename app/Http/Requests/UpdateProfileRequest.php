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
            // ФИО, табельный номер, подразделение и дату рождения меняют только кадры
            'phone' => 'sometimes|string|min:10|max:15|unique:users,phone,' . $this->user()->id,
            'email' => 'sometimes|required|string|email|max:30|unique:users,email,' . $this->user()->id,
        ];
    }
}
