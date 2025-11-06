<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class GalleryResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        $media = collect(json_decode($this->media_url, true))
            ->map(fn($file) => url('storage/' . ltrim($file['download_link'], '/')))
            ->values();
        return [
            'id' => $this->id,
            'title' => $this->title,
            'description' => $this->description,
            'media' => $media,
            'published_at' => $this->published_at?->format('H:i d.m.y'),
            'tags' => $this->tags,
        ];
    }
}
