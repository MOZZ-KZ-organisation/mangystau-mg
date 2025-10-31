<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class NewspaperDetailResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'pdf_url' => $this->pdf_url,
            'published_at' => optional($this->published_at)->toDateTimeString(),
        ];
    }
}
