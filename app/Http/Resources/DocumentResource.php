<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class DocumentResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        $files = json_decode($this->file_path, true);
        $file = $files[0] ?? null;
        return [
            'id' => $this->id,
            'file_url' => $file ? url('storage/' . $file['download_link']) : null,
            'original_name' => $file['original_name'] ?? 'Unknown',
            //'created_at' => $this->created_at->format('d.m.Y'),
            'file_size' => $this->getFileSize(),
        ];
    }
}
