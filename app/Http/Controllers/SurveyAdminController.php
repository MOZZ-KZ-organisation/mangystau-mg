<?php

namespace App\Http\Controllers;

use App\Http\Requests\SurveyRequest;
use App\Models\Survey;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;

class SurveyAdminController extends Controller
{
    public function index()
    {
        $surveys = Survey::latest()->paginate(10);
        return view('surveys.index', compact('surveys'));
    }

    public function show(Survey $survey)
    {
        return view('surveys.show', compact('survey'));
    }

    public function create()
    {
        return view('surveys.create');
    }

    public function store(SurveyRequest $request)
    {
        $data = $request->validated();
        if ($request->hasFile('images')) {
            $data['images'] = array_map(function ($image) {
                return $image->store('surveys', 'public');
            }, $request->file('images'));
        } else {
            $data['images'] = [];
        }
        $survey = Survey::create([
            'title' => $data['title'],
            'questions' => json_encode($data['questions']),
            'images' => json_encode($data['images']),
        ]);
        return response()->json(['message' => 'Анкета создана!', 'survey' => $survey], 201);
    }

    public function edit(Survey $survey)
    {
        return view('surveys.edit', compact('survey'));
    }

    public function update(Request $request, Survey $survey)
    {
        if ($request->has('delete_image')) {
            $oldImages = json_decode($survey->images, true);
            $newImages = array_filter($oldImages, function ($img) use ($request) {
                return $img !== $request->delete_image;
            });
            Storage::disk('public')->delete($request->delete_image);
            $survey->update(['images' => json_encode(array_values($newImages))]);
            return response()->json(['success' => true]);
        }
        $data = $request->only(['title', 'questions']);
        $data['questions'] = json_encode($data['questions']);
        if ($request->hasFile('images')) {
            $newImages = array_map(function ($image) {
                return $image->store('surveys', 'public');
            }, $request->file('images'));
            $oldImages = json_decode($survey->images, true) ?? [];
            $data['images'] = array_merge($oldImages, $newImages);
        } else {
            $data['images'] = json_decode($survey->images, true) ?? [];
        }
        $survey->update(['title' => $data['title'], 'questions' => $data['questions'], 'images' => json_encode($data['images'])]);    
        return response()->json(['message' => 'Анкета обновлена!', 'survey' => $survey]);
    }

    public function destroy(Survey $survey)
    {
        $survey->delete();
        return redirect()->route('surveys.index')->with('success', 'Анкета удалена!');
    }
}
