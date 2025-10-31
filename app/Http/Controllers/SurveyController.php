<?php

namespace App\Http\Controllers;

use App\Http\Requests\SurveyRequest;
use App\Http\Requests\SurveyResultRequest;
use App\Http\Resources\SurveyResource;
use App\Http\Resources\SurveyResultResource;
use App\Models\Survey;
use App\Models\SurveyResult;
use Illuminate\Http\Request;

class SurveyController extends Controller
{
    public function store(SurveyRequest $request)
    {
        $survey = Survey::create($request->validated());
        return new SurveyResource($survey);
    }

    public function index()
    {
        $surveys = Survey::all();
        return SurveyResource::collection($surveys);
    }

    public function show(Survey $survey)
    {
        return new SurveyResource($survey);
    }

    public function storeResult(SurveyResultRequest $request)
    {
        $result = SurveyResult::create($request->validated());
        return new SurveyResultResource($result);
    }

    public function indexResults(Survey $survey)
    {
        $results = $survey->results;
        return SurveyResultResource::collection($results);
    }

    public function showResults(SurveyResult $result)
    {
        return new SurveyResultResource($result);
    }
}
