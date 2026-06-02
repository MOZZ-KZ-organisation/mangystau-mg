<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class NewsResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        $user = $request->user();
        $isShowRequest = $request->route()->getName() === 'news.show' || $request->route()->getName() === 'news.like' || $request->route()->getName() === 'news.unlike'; 
        $data = [
            'id' => $this->id,
            'title' => $this->title,
            'description' => $this->description,
            'media_url' => $this->getMediaUrl(),
            'tags' => $this->getTags(),
            'published_at' => $this->published_at->toDateTimeString(),
        ];
        if ($isShowRequest) {
            $data['likes_count'] = $this->likes_count;
            $data['views_count'] = $this->views_count;
            $data['has_liked'] = $this->likes()->where('user_id', $user->id)->exists();
        }
        return $data;
    }

    private function getMediaUrl()
    {
        $media = json_decode($this->media_url, true);
        if (is_array($media) && !empty($media)) {
            return array_map(function ($item) {
                return url('storage/' . ltrim($item['download_link'], '/'));
            }, $media);
        }
        return $this->media_url ? [url('storage/' . ltrim($this->media_url, '/'))] : [];
    }

    private function getTags()
    {
        $tags = json_decode($this->getRawOriginal('tags'), true);
        return is_array($tags) ? $tags : [];
    }
}