<?php

namespace App\Http\Controllers;

use App\Http\Requests\StoreDocumentRequest;
use App\Http\Resources\DocumentResource;
use App\Models\Document;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;

class DocumentController extends Controller
{
    public function store(StoreDocumentRequest $request)
    {
        $file = $request->file('file');
        $path = $file->store('documents', 'public');
        $document = Document::create([
            'file_path' => $path,
            'original_name' => $file->getClientOriginalName(),
            'text' => $request->text,
        ]);
        return new DocumentResource($document);
    }

    public function index()
    {
        $documents = Document::all()
            ->groupBy(fn($doc) => $doc->created_at->format('Y-m'))
            ->map(fn($group) => [
                'month_year' => $group->first()->getFormattedDateAttribute(),
                'documents' => DocumentResource::collection($group),
            ])->values();;
        return response()->json($documents);
    }

    public function download(Document $document)
    {
        $fileData = json_decode($document->file_path, true)[0] ?? null;
        if (!$fileData || !isset($fileData['download_link'], $fileData['original_name'])) {
            return response()->json(['error' => 'Invalid file data'], 400);
        }
        $filePath = storage_path('app/public/' . $fileData['download_link']);
        if (!file_exists($filePath)) {
            return response()->json(['error' => 'File not found'], 404);
        }
        return response()->download($filePath, $fileData['original_name']);
    }

    public function destroy(Document $document)
    {
        Storage::disk('public')->delete($document->file_path);
        $document->delete();
        return response()->json(['message' => 'DELETED'], 200);
    }
}
