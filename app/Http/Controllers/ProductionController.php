<?php

namespace App\Http\Controllers;

use App\Models\ProductionRecord;
use Illuminate\Support\Carbon;

class ProductionController extends Controller
{
    private const DAYS = 30;

    /** Последние 30 суток до последнего внесённого дня. Оба языка сразу, чтобы сохранённые данные работали без связи */
    public function index()
    {
        $last = ProductionRecord::max('date');
        if (! $last) {
            return response()->json(['data' => []]);
        }
        $records = ProductionRecord::with('site')
            ->where('date', '>=', Carbon::parse($last)->subDays(self::DAYS - 1)->toDateString())
            ->orderBy('date')->get();

        return response()->json(['data' => $records->groupBy('date')->map(fn ($day, $date) => [
            'date' => $date,
            'oil_fact' => round($day->sum('oil_fact'), 2),
            // План за день известен, только если он есть у каждого объекта
            'oil_plan' => $day->contains('oil_plan', null) ? null : round($day->sum('oil_plan'), 2),
            'sites' => $day->sortBy('site.name_ru')->map(fn ($record) => [
                'name_ru' => $record->site->name_ru,
                'name_kz' => $record->site->name_kz,
                'oil_fact' => $record->oil_fact,
                'oil_plan' => $record->oil_plan,
            ])->values(),
        ])->values()]);
    }
}
