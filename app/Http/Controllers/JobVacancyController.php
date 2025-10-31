<?php

namespace App\Http\Controllers;

use App\Http\Requests\JobResponseRequest;
use App\Http\Resources\JobVacancyDetailsResource;
use App\Http\Resources\JobVacancyResource;
use App\Models\JobResponse;
use App\Models\JobVacancy;
use Illuminate\Http\Request;

class JobVacancyController extends Controller
{
    public function index()
    {
        $vacancies = JobVacancy::orderByDesc('created_at')->paginate(10);
        return JobVacancyResource::collection($vacancies);
    }

    public function show($id)
    {
        $vacancy = JobVacancy::findOrFail($id);
        $vacancy->incrementViews();
        return new JobVacancyDetailsResource($vacancy);
    }

    public function response(JobResponseRequest $request)
    {
        $user = $request->user();
        $vacancyId = $request->input('job_vacancy_id');
        $exists = JobResponse::where('user_id', $user->id)
            ->where('job_vacancy_id', $vacancyId)
            ->exists();
        if ($exists) {
            return response()->json([
                'message' => 'Вы уже откликались на эту вакансию'
            ], 409);
        }
        JobResponse::create([
            'user_id' => $user->id,
            'job_vacancy_id' => $vacancyId,
            'message' => $request->message,
        ]);
        return response()->json(['message' => 'Отклик успешно отправлен'], 201);
    }
}
