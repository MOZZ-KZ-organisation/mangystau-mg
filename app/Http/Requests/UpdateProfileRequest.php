<?php

namespace App\Http\Requests;

use App\Rules\UniquePhone;
use App\Support\Phone;
use Illuminate\Foundation\Http\FormRequest;

class UpdateProfileRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    protected function prepareForValidation(): void
    {
        if (! is_string($this->phone)) {
            return;
        }
        if (Phone::isCutCopy($this->phone, $this->user()->phone)) {
            // Сотрудник телефон не менял
            $this->getInputSource()->remove('phone');

            return;
        }
        $this->merge(['phone' => Phone::normalize($this->phone)]);
    }

    public function rules(): array
    {
        return [
            // ФИО, табельный номер, подразделение и дату рождения меняют только кадры
            'phone' => ['sometimes', 'string', 'regex:' . Phone::PATTERN, new UniquePhone($this->user()->id)],
            'email' => 'sometimes|required|string|email|max:30|unique:users,email,' . $this->user()->id,
        ];
    }
}
