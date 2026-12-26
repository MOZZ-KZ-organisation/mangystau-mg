<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class EmployeeRequestResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'type' => $this->type,
            'certificate_type' => $this->certificate_type,
            'start_date' => $this->start_date?->toDateString(),
            'end_date' => $this->end_date?->toDateString(),
            'comment' => $this->comment,
            'status' => $this->status,
            'decision_comment' => $this->decision_comment,
            'decided_at' => $this->decided_at?->toIso8601String(),
            'decided_by' => $this->decider?->name,
            'created_at' => $this->created_at->toIso8601String(),
            'employee' => [
                'name' => $this->user->name,
                'employee_number' => $this->user->employee_number,
                'subdivision' => $this->user->subdivision?->name,
            ],
        ];
    }
}
