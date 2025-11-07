<?php

namespace App\Http\Controllers;

use App\Http\Resources\AppointmentResource;
use App\Http\Resources\MedicalServiceResource;
use App\Models\Appointment;
use App\Models\MedicalService;
use Illuminate\Http\Request;

class MedicalServiceController extends Controller
{
    public function index()
    {
        $service = MedicalService::with('servicesList')->first();
        return MedicalServiceResource::collection($services);
    }

    public function contacts()
    {
        $contacts = [
            ['type' => 'WhatsApp', 'value' => '+7 7292 55 55 55'],
            ['type' => 'Phone', 'value' => '+7 7292 55 55 55'],
        ];
        return response()->json($contacts);
    }

    public function storeAppointment(Request $request)
    {
        $appointment = Appointment::create($request->validated());
        return new AppointmentResource($appointment);
    }
}
