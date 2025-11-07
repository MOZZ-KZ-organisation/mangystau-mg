<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class MedicalServiceResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'title' => $this->title,
            'description' => $this->description,
            'location' => $this->location,
            'schedule' => $this->schedule,
            'contacts' => [
                'phone' => $this->phone,
                'whatsapp' => $this->whatsapp,
            ],
            'services_list' => ServiceItemResource::collection($this->whenLoaded('servicesList')),
        ];
    }
}
