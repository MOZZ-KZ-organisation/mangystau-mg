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
            'body' => 'required|string|max:1000',
            'media' => 'nullable|array',
            'media.*' => 'file|max:20480|mimes:
                jpg,jpeg,png,webp,
                mp4,mov,qt
            ',
        ];
    }
}
