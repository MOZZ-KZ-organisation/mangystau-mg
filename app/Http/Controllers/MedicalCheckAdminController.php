<?php

namespace App\Http\Controllers;

use App\Models\TerminalEvent;
use App\Support\Clearance;
use Carbon\CarbonImmutable;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

/** Журнал предсменных осмотров: только просмотр */
class MedicalCheckAdminController extends Controller
{
    public function index(Request $request)
    {
        abort_unless($request->user()->hasPermission('browse_medical_checks'), 403);
        $filters = $request->validate([
            'date' => 'nullable|date_format:Y-m-d',
            'decision' => ['nullable', Rule::in(array_keys(Clearance::DECISIONS))],
            'number' => 'nullable|string|max:50',
        ]);
        $date = CarbonImmutable::parse($filters['date'] ?? 'today')->startOfDay();
        $checks = TerminalEvent::with('terminal', 'user', 'scanner')
            ->whereNotNull('decision')->where('result', TerminalEvent::ACCEPTED)
            ->where('scanned_at', '>=', $date)->where('scanned_at', '<', $date->addDay())
            ->when($filters['number'] ?? null, fn ($q, $number) => $q->whereHas('user', fn ($q) => $q->where('employee_number', $number)));

        return view('admin.medical-checks', [
            'date' => $date->toDateString(),
            'decision' => $filters['decision'] ?? null,
            'number' => $filters['number'] ?? null,
            'counts' => (clone $checks)->toBase()->selectRaw('decision, count(*) as total')->groupBy('decision')->pluck('total', 'decision'),
            'checks' => $checks->when($filters['decision'] ?? null, fn ($q, $decision) => $q->where('decision', $decision))
                ->latest('scanned_at')->latest('id')->paginate(50)->withQueryString(),
        ]);
    }
}
