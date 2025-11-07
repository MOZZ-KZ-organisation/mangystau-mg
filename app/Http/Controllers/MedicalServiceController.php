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
        $services = MedicalService::with('servicesList')->get();
        return MedicalServiceResource::collection($services);
    }

    public function show($id)
    {
        $service = MedicalService::with('servicesList')->findOrFail($id);
        return new MedicalServiceResource($service);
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
