<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class NewspaperDetailResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        $arr = json_decode($this->pdf_file, true);
        $file = $arr[0]['download_link'] ?? null;
        return [
            'id' => $this->id,
            'pdf_file' => url('storage/' . ltrim($file, '/')),
            'published_at' => $this->created_at->format('Y-m-d'),
        ];
    }
}
