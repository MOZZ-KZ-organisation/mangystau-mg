<?php

namespace App\Http\Controllers;

use App\Http\Resources\LaborProtectionSectionResource;
use App\Models\LaborProtectionSection;
use Illuminate\Http\Request;

class LaborProtectionSectionController extends Controller
{
    public function index()
    {
        $sections = LaborProtectionSection::where('is_active', true)->get();
        return LaborProtectionSectionResource::collection($sections);
    }
}