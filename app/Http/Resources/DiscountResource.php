<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class DiscountResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'title' => $this->title,
            'address' => $this->address,
            'cities' => $this->cities ? array_map('trim', explode(',', $this->cities)) : [],
            'is_online' => $this->is_online,
            'is_offline' => $this->is_offline,
            'promo_code' => $this->promo_code,
            'note' => $this->note,
            'daily_time' => ($this->daily_start && $this->daily_end)
                ? 'с ' . substr($this->daily_start, 0, 5) . ' до ' . substr($this->daily_end, 0, 5)
                : null,
            'ends_at' => optional($this->ends_at)->toDateString(),
        ];
    }
}
