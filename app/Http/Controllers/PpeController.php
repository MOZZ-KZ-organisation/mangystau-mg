<?php

namespace App\Http\Controllers;

use App\Models\PpeIssue;
use Illuminate\Http\Request;

class PpeController extends Controller
{
    /**
     * Средства защиты, которые сейчас у сотрудника: видит только свои.
     * Оба языка сразу, чтобы сохранённый список работал без связи после смены языка.
     */
    public function index(Request $request)
    {
        return response()->json(['data' => PpeIssue::listFor($request->user()->id)]);
    }
}
