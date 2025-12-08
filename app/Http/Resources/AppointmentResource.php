<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class AppointmentResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'user_name' => $this->user_name,
            'employee_number' => $this->employee_number,
            'child_name' => $this->child_name,
            'notes' => $this->notes,
            'phone' => $this->phone,
            'created_at' => $this->created_at->toDateTimeString(),
        ];
    }
}
