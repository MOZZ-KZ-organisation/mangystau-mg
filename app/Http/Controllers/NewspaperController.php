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
        $newspapers = Newspaper::orderByDesc('published_at')->paginate(10);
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
        $path = storage_path('app/public/' . ltrim($newspaper->pdf_file, '/'));
        if (!file_exists($path)) {
            return response()->json(['error' => 'File not found'], 404);
        }
        return response()->download($path, 'gazeta.pdf');
    }
}
