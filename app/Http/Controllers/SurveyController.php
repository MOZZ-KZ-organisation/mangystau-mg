<?php

namespace App\Http\Controllers;

use App\Http\Requests\StoreSurveyAnswerRequest;
use App\Http\Resources\SurveyResource;
use App\Http\Resources\SurveyDatailsResource;
use App\Models\Survey;
use App\Models\SurveyAnswer;

class SurveyController extends Controller
{
    public function index()
    {
        $surveys = Survey::withCount('questions')->get();
        return SurveyResource::collection($surveys);
    }

    public function show($id){
        $survey = Survey::with('questions.options')->findOrFail($id);
        return new SurveyDatailsResource($survey);
    }

    public function storeAnswers(StoreSurveyAnswerRequest $request){
        foreach($request->answers as $a){
            SurveyAnswer::create([
                'survey_id'=>$request->survey_id,
                'question_id'=>$a['question_id'],
                'option_id'=>$a['option_id'] ?? null,
                'text_answer'=>$a['text_answer'] ?? null,
                'rating_answer'=>$a['rating_answer'] ?? null,
                'user_id'=>auth()->id() ?? null,
            ]);
        }
        return response()->json(['status'=>'ok']);
    }
}
