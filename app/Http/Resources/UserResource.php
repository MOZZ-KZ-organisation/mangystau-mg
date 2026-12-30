<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class UserResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'name' => $this->name,
            'phone' => $this->phone,
            'email' => $this->email,
            'birth_date' => $this->birth_date?->format('Y-m-d'),
            'employee_number' => $this->employee_number,
            'role' => $this->role?->name,
            'subdivision' => $this->subdivision?->name,
            // Ждут подтверждения кадрами; null — контакт не меняется
            'pending_contacts' => $this->pendingContacts()->first()?->only('phone', 'email'),
        ];
    }
}
