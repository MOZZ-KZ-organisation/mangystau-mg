<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class AnnouncementResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        $lang = $request->header('Accept-Language', 'ru');
        return [
            'id' => $this->id,
            'title' => $lang === 'kz' ? $this->title_kz : $this->title_ru,
            'body' => $lang === 'kz' ? $this->body_kz : $this->body_ru,
            'created_at' => $this->created_at->format('d.m.Y H:i'),
        ];
    }
}