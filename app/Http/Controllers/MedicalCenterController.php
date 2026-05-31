<?php

namespace App\Http\Controllers;

use App\Http\Resources\MedicalCenterResource;
use App\Models\MedicalCenter;
use Illuminate\Http\Request;

class MedicalCenterController extends Controller
{
    public function show(): MedicalCenterResource
    {
        $center = MedicalCenter::firstOrFail();
        return new MedicalCenterResource($center);
    }
}