<?php

namespace App\Http\Controllers;

use App\Http\Resources\LaborProtectionSectionResource;
use App\Models\LaborProtectionSection;
use Illuminate\Http\Request;

class LaborProtectionSectionController extends Controller
{
    public function index()
    {
        $sections = LaborProtectionSection::all();
        return LaborProtectionSectionResource::collection($sections);
    }
}