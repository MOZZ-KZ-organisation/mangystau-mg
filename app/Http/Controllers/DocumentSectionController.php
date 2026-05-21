<?php

namespace App\Http\Controllers;

use App\Models\DocumentSection;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;

class DocumentSectionController extends Controller
{
    public function show(Request $request, string $slug)
    {
        $section = DocumentSection::query()
            ->with('items')->where('slug', $slug)->firstOrFail();
        return response()->json([
            'title' => $section->title,
            'description' => $section->description,
            'image' => url(Storage::url($section->image_url)),
            'items' => $section->items->map(function ($item) {
                return [
                    'title' => $item->title,
                    'file' => $item->file 
                        ? url(asset('storage/' . $item->file))
                        : null,
                ];
            }),
        ]);
    }
}
