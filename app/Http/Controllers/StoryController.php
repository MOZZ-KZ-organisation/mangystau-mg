<?php

namespace App\Http\Controllers;

use App\Http\Requests\StoryRequest;
use App\Http\Resources\StoryResource;
use App\Models\Story;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;

class StoryController extends Controller
{
    public function store(StoryRequest $request)
    {
        $mediaPaths = [];
        if ($request->hasFile('media_files')) {
            foreach ($request->file('media_files') as $file) {
                $path = $file->store('stories', 'public'); 
                $mediaPaths[] = $path;
            }
        }
        $story = Story::create([
            'title' => $request->title,
            'media_files' => $mediaPaths,
        ]);
        return new StoryResource($story);
    }

    public function index()
    {
        $stories = Story::latest()->get();
        return StoryResource::collection($stories);
    }

    public function show(Story $story)
    {
        return new StoryResource($story);
    }

    public function destroy(Story $story)
    {
        if ($story->media_files) {
            foreach ($story->media_files as $media) {
                Storage::disk('public')->delete($media);
            }    
        }
        $story->delete();
        return response()->json(['message' => 'DELETED'], 200);
    }
}
