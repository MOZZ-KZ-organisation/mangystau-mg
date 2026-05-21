<?php

namespace App\Http\Controllers;

use App\Http\Resources\NewspaperDetailResource;
use App\Http\Resources\NewspaperResource;
use App\Models\Newspaper;
use Illuminate\Http\Request;

class NewspaperController extends Controller
{
    public function index()
    {
        $newspapers = Newspaper::latest()->paginate(10);
        return NewspaperResource::collection($newspapers);
    }

    public function show($id)
    {
        $newspaper = Newspaper::findOrFail($id);
        return new NewspaperDetailResource($newspaper);
    }

    public function download($id)
    {
        $newspaper = Newspaper::findOrFail($id);
        $arr = json_decode($newspaper->pdf_file, true);
        $file = $arr[0]['download_link'] ?? null;
        if (!$file) {
            return response()->json(['error' => 'File not found'], 404);
        }
        $path = storage_path('app/public/' . ltrim($file, '/'));
        if (!file_exists($path)) {
            return response()->json(['error' => 'File not found'], 404);
        }
        $filename = $newspaper->title ? ($newspaper->title.'.pdf') : 'gazeta.pdf';
        return response()->download($path, $filename);
    }
}
