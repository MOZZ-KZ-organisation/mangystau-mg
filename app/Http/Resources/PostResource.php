<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class PostResource extends JsonResource
{
    public function toArray($request)
    {
        return [
            'id'        => $this->id,
            'title'     => $this->title,
            'author'    => $this->author,
            'date'      => $this->published_at?->format('d.m.Y'),
            'body'      => $this->body,
            'language'  => $this->language,
        ];
    }
}
