<?php

namespace App\Http\Controllers;

use App\Models\WorkDay;
use Carbon\CarbonImmutable;
use Illuminate\Http\Request;

class WorkScheduleController extends Controller
{
    /** График и табель за месяц: сотрудник видит только свои */
    public function show(Request $request)
    {
        $request->validate(['month' => 'required|date_format:Y-m']);
        $month = CarbonImmutable::createFromFormat('!Y-m', $request->query('month'));

        $days = WorkDay::where('user_id', $request->user()->id)
            ->where('date', '>=', $month->toDateString())
            ->where('date', '<', $month->addMonth()->toDateString())
            ->orderBy('date')->get();

        return response()->json(['data' => [
            'month' => $month->format('Y-m'),
            'is_demo' => $days->contains('is_demo', true),
            'days' => $days->map(fn (WorkDay $day) => $day->describe()),
            'totals' => [
                'planned_shifts' => $days->whereIn('type', WorkDay::SHIFTS)->count(),
                'planned_hours' => $days->sum('planned_hours'),
                'worked_shifts' => $days->where('worked_hours', '>', 0)->count(),
                'worked_hours' => $days->sum('worked_hours'),
                'overtime_hours' => $days->sum('overtime_hours'),
            ],
        ]]);
    }
}
