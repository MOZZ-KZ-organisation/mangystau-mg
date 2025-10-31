<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class NotificationResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'type' => $this->type,
            'title' => $this->title,
            'text' => $this->text,
            'appeal_id' => $this->appeal_id,
            'is_read' => $this->is_read,
            'created_at' => $this->created_at->toDateTimeString(),
        ];
    }
}
