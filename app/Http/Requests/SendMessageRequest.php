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
            'media.*' => [
                'file',
                'max:20480',
                function ($attr, $file, $fail) {
                    $mime = $file->getMimeType();

                    if (
                        !str_starts_with($mime, 'image/')
                        && !str_starts_with($mime, 'video/')
                    ) {
                        $fail('Разрешены только фото и видео');
                    }
                },
            ],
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
