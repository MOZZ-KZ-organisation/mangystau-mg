<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class JobVacancyDetailsResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'title' => $this->title,
            'salary' => $this->salary ? number_format($this->salary, 0, '', ' ') . ' ₸' : null,
            'employment_type' => $this->employment_type_ru,
            'schedule' => $this->schedule,
            'work_hours' => $this->work_hours,
            'payment_frequency' => $this->payment_frequency,
            'experience' => $this->experience,
            'medical_book_required' => $this->medical_book_required,
            'description' => $this->description,
            'phone' => $this->phone,
            'views_count' => $this->views_count,
        ];
    }
}
