<?php

namespace App\Http\Controllers;

use App\Http\Requests\StoreSurveyAnswerRequest;
use App\Http\Resources\SurveyResource;
use App\Http\Resources\SurveyDatailsResource;
use App\Models\Survey;
use App\Models\SurveyAnswer;
use App\Models\User;
use Illuminate\Support\Facades\DB;

class SurveyController extends Controller
{
    public function index()
    {
        $surveys = Survey::withCount('questions')->withExists('myAnswers')->get();
        return SurveyResource::collection($surveys);
    }

    public function show($id){
        $survey = Survey::with('questions.options')->withExists('myAnswers')->findOrFail($id);
        return new SurveyDatailsResource($survey);
    }

    public function storeAnswers(StoreSurveyAnswerRequest $request){
        $isSaved = DB::transaction(function () use ($request) {
            // Блокировка не даёт двум одновременным запросам сохраниться дважды
            User::whereKey(auth()->id())->lockForUpdate()->first();
            $mine = ['survey_id' => $request->integer('survey_id'), 'user_id' => auth()->id()];
            if (SurveyAnswer::where($mine)->exists()) {
                return false;
            }
            foreach ($request->answers as $a) {
                SurveyAnswer::create($mine + [
                    'question_id' => $a['question_id'], 'option_id' => $a['option_id'],
                ]);
            }

            return true;
        });

        return $isSaved
            ? response()->json(['status' => 'ok'])
            : response()->json(['message' => 'ALREADY_ANSWERED'], 409);
    }
}
