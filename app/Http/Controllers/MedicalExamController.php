<?php

namespace App\Http\Controllers;

use App\Models\MedicalExam;
use Illuminate\Http\Request;

class MedicalExamController extends Controller
{
    /** Сотрудник видит только свой срок. null — срок не указан */
    public function show(Request $request)
    {
        $exam = MedicalExam::where('user_id', $request->user()->id)->first();

        return response()->json(['data' => $exam?->describe()]);
    }
}
