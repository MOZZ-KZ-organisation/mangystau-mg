<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class AppointmentRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true; 
    }

    public function rules(): array
    {
        return [
            'doctor_name' => 'required|string|max:255',
            'employee_number' => 'required|string|max:50',
            'child_name' => 'required|string|max:255',
            'notes' => 'nullable|string',
            'phone' => 'required|string|max:20',
        ];
    }
}
