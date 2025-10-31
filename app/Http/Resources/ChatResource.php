<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class ChatResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'title' => $this->title,
            'messages' => $this->messages()
                ->orderBy('created_at')
                ->get()
                ->groupBy(function ($msg) {
                    return $msg->created_at->format('Y-m-d');
                })
                ->map(function ($group) use ($request) {
                    return MessageResource::collection($group);
                })
                ->map(function ($items, $date) {
                    return [
                        'date' => $date,
                        'items' => $items->values()
                    ];
                })->values()
        ];
    }
}
