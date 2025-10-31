<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class MessageResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'message' => $this->message,
            'created_at' => $this->created_at->format('H:i'),
            'is_me' => $this->sender_id === $request->user()->id,
            'is_read' => (bool) $this->is_read,
        ];
    }
}
