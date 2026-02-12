<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class SupportMessageResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id'=>$this->id,
            'body'=>$this->body,
            'is_mine'=> $this->user_id === auth()->id(),
            'time'=>$this->created_at->format('H:i'),
            'date'=>$this->created_at->toDateString(),
            'media' => $this->media->map(fn($m) => [
                'type' => $m->type,
                'url' => url(asset('storage/'.$m->path)),
            ]),
        ];
    }
}
