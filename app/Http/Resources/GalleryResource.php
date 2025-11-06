<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class GalleryResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        $mediaArray = json_decode($this->media_url, true);
        $mediaUrl = null;
        if (!empty($mediaArray) && isset($mediaArray[0]['download_link'])) {
            $mediaUrl = url('storage/' . ltrim($mediaArray[0]['download_link'], '/'));
        }
        return [
            'id' => $this->id,
            'title' => $this->title,
            'description' => $this->description,
            'media_url' => $mediaUrl,
            'published_at' => $this->published_at?->format('H:i d.m.y'),
            'tags' => $this->tags,
        ];
    }
}
