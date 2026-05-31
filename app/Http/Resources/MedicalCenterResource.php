<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class MedicalCenterResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id'       => $this->id,
            'name'     => $this->name,
            'slogan'   => $this->slogan,
            'address'  => $this->address,
            'map_url'  => $this->map_url,
            'schedule' => $this->schedule,
            'phone'    => $this->phone,
        ];
    }
}