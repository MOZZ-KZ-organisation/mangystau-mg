<?php

namespace App\Http\Controllers;

use App\Jobs\SendPush;
use App\Models\Briefing;
use App\Models\User;
use Illuminate\Http\Request;

class BriefingAdminController extends Controller
{
    public function index(Request $request)
    {
        $this->allow($request);

        return $this->page(null);
    }

    public function edit(Request $request, Briefing $briefing)
    {
        $this->allow($request);

        return $this->page($briefing);
    }

    public function store(Request $request)
    {
        $this->allow($request);
        $briefing = Briefing::create($this->validated($request));

        SendPush::toAll(['ru' => 'Новый инструктаж', 'kz' => 'Жаңа нұсқама'], ['ru' => $briefing->title_ru, 'kz' => $briefing->title_kz], 'briefings');

        return back()->with(['message' => 'Инструктаж добавлен', 'alert-type' => 'success']);
    }

    /** Исправление опечатки: отметки сотрудников остаются, второе уведомление не уходит */
    public function update(Request $request, Briefing $briefing)
    {
        $this->allow($request);
        $briefing->update($this->validated($request));

        return redirect()->route('admin.briefing')->with(['message' => 'Инструктаж сохранён', 'alert-type' => 'success']);
    }

    public function toggle(Request $request, Briefing $briefing)
    {
        $this->allow($request);
        $briefing->update(['is_active' => ! $briefing->is_active]);

        return back();
    }

    public function show(Request $request, Briefing $briefing)
    {
        $this->allow($request);
        $filters = $request->validate([
            'number' => 'nullable|string|max:50',
            'show' => 'nullable|in:missing',
        ]);
        $all = fn () => User::when($filters['number'] ?? null, fn ($q, $number) => $q->where('employee_number', $number));
        // Не проходили или срок истёк. Уволенным напоминать не нужно
        $missing = fn () => $all()->whereNull('access_blocked_at')->whereNotIn('id', $briefing->validCompletions()->select('user_id'));

        $users = (($filters['show'] ?? null) ? $missing() : $all())->orderBy('name')->orderBy('id')->paginate(50)->withQueryString();
        $done = $briefing->completions()->whereIn('user_id', $users->pluck('id'))
            ->orderBy('completed_at')->get()->keyBy('user_id');

        return view('admin.briefing-report', [
            'briefing' => $briefing,
            'users' => $users,
            'done' => $done,
            'number' => $filters['number'] ?? null,
            'show' => $filters['show'] ?? null,
            'counts' => [null => $all()->count(), 'missing' => $missing()->count()],
        ]);
    }

    private function page(?Briefing $briefing)
    {
        return view('admin.briefings', ['briefing' => $briefing, 'briefings' => Briefing::latest('id')->paginate(20)]);
    }

    private function validated(Request $request): array
    {
        return $request->validate([
            'title_ru' => 'required|string|max:255',
            'title_kz' => 'required|string|max:255',
            'content_ru' => 'required|string|max:20000',
            'content_kz' => 'required|string|max:20000',
            'valid_days' => 'nullable|integer|min:1|max:3650',
        ]);
    }

    private function allow(Request $request): void
    {
        abort_unless($request->user()->hasPermission('browse_briefing'), 403);
    }
}
