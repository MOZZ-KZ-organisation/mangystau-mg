<?php

namespace App\Http\Controllers;

use App\Models\ShiftCheckIn;
use App\Models\WorkDay;
use Carbon\CarbonImmutable;
use Illuminate\Http\Request;

/** Кадры: кто и когда начал смену, кто опоздал и кто не отметился. Только просмотр */
class ShiftCheckInAdminController extends Controller
{
    public function index(Request $request)
    {
        abort_unless($request->user()->hasPermission('browse_shift_check_ins'), 403);
        $filters = $request->validate([
            'date' => 'nullable|date_format:Y-m-d',
            'number' => 'nullable|string|max:50',
            'show' => 'nullable|in:late,missing',
        ]);
        $date = CarbonImmutable::parse($filters['date'] ?? 'today')->toDateString();
        $show = $filters['show'] ?? null;
        $employee = fn ($q) => $q->when($filters['number'] ?? null, fn ($q, $number) => $q->whereHas('user', fn ($q) => $q->where('employee_number', $number)));

        $checkIns = fn () => $employee(ShiftCheckIn::with('user.subdivision')->where('date', $date));
        // Меньше минуты опозданием не считаем, поэтому сравниваем целыми минутами
        $late = fn ($q) => $q->whereNotNull('shift_starts_at')->whereRaw($this->lateSql());
        // Смена уже началась, доступ не закрыт, отметки нет
        $missing = fn () => $employee(WorkDay::with('user.subdivision')->whereIn('type', WorkDay::SHIFTS)
            ->where('date', '>=', $date)->where('date', '<', CarbonImmutable::parse($date)->addDay()->toDateString())
            ->when($date === today()->toDateString(), fn ($q) => $q->where(fn ($q) => $q->whereNull('starts_at')->orWhere('starts_at', '<=', now()->format('H:i:s'))))
            ->when($date > today()->toDateString(), fn ($q) => $q->whereRaw('1 = 0'))
            ->whereHas('user', fn ($q) => $q->whereNull('access_blocked_at'))
            ->whereNotIn('user_id', ShiftCheckIn::where('date', $date)->select('user_id')));

        $rows = match ($show) {
            'missing' => $missing()->orderBy('starts_at')->orderBy('id'),
            'late' => $checkIns()->where($late)->orderBy('checked_in_at')->orderBy('id'),
            default => $checkIns()->orderBy('checked_in_at')->orderBy('id'),
        };

        return view('admin.shift-check-ins', [
            'date' => $date,
            'number' => $filters['number'] ?? null,
            'show' => $show,
            'counts' => [null => $checkIns()->count(), 'late' => $checkIns()->where($late)->count(), 'missing' => $missing()->count()],
            'rows' => $rows->paginate(50)->withQueryString(),
        ]);
    }

    private function lateSql(): string
    {
        return ShiftCheckIn::query()->getConnection()->getDriverName() === 'sqlite'
            ? "strftime('%s', checked_in_at) - strftime('%s', shift_starts_at) >= 60"
            : 'timestampdiff(second, shift_starts_at, checked_in_at) >= 60';
    }
}
