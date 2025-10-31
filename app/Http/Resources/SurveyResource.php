<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class SurveyResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        $questions = is_array($this->questions) ? $this->questions : json_decode($this->questions, true);
        $images = is_array($this->images) ? $this->images : json_decode($this->images, true);
        return [
            'id' => $this->id,
            'title' => $this->title,
            'questions' => array_values($questions ?? []),
            'questions_count' => is_array($questions) ? count($questions) : 0,
            'images' => $images ? array_map(fn($img) => asset('storage/' . $img), $images) : [],
            'created_at' => $this->created_at->format('Y-m-d'),
        ];
    }
}
