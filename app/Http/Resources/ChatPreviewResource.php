<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class ChatPreviewResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'title' => $this->title,
            'last_message' => $this->lastMessage ? new MessageResource($this->lastMessage) : null,
            'unread_count' => $this->unreadMessages()
                ->where('sender_id', '!=', $request->user()->id)
                ->count(),
        ];
    }
}
