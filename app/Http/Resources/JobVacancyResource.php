<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class JobVacancyResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'title' => $this->title,
            'salary' => $this->salary ? number_format($this->salary, 0, '', ' ') . ' ₸' : null,
            'employment_type' => $this->employment_type_ru,
            'schedule' => $this->schedule,
        ];
    }
}
