<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class PostListResource extends JsonResource
{
   public function toArray($request)
    {
        return [
            'id'           => $this->id,
            'title'        => $this->title,
            'preview'      => mb_substr(strip_tags($this->body), 0, 120) . '...',
            'date'         => $this->published_at?->format('d.m.Y'),
            'author'       => $this->author,
            'language'     => $this->language,
        ];
    }
}
