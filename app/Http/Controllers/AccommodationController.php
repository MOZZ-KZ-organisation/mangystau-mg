<?php

namespace App\Http\Controllers;

use App\Http\Resources\AccommodationPageResource;
use App\Models\AccommodationPage;
use Illuminate\Http\Request;

class AccommodationController extends Controller
{
    public function index()
    {
        $page = AccommodationPage::with('phones')->first();
        if (!$page) {
            return response()->json(['message' => 'Page not found'], 404);
        }
        return new AccommodationPageResource($page);
    }
}