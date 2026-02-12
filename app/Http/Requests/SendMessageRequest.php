<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class SendMessageRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'body' => 'nullable|string|max:1000',
            'media' => 'nullable|array',
            'media.*' => 'file|max:20480|mimes:
                jpg,jpeg,png,webp,
                mp4,mov,qt
            ',
        ];
    }

    public function withValidator($validator)
    {
        $validator->after(function ($v) {
            if (!$this->body && !$this->hasFile('media')) {
                $v->errors()->add('message', 'Сообщение не может быть пустым');
            }
        });
    }
}
