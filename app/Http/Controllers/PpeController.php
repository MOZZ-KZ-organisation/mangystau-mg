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
        $issues = PpeIssue::with('type')->open()->where('user_id', $request->user()->id)
            ->orderByRaw('replace_at is null')->orderBy('replace_at')->orderBy('id')->get();

        return response()->json(['data' => $issues->map(fn (PpeIssue $issue) => [
            'id' => $issue->id,
            'name_ru' => $issue->type->name_ru,
            'name_kz' => $issue->type->name_kz,
            'size' => $issue->size,
            'quantity' => $issue->quantity,
            'issued_at' => $issue->issued_at->toDateString(),
            'replace_at' => $issue->replace_at?->toDateString(),
        ])]);
    }
}
