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

        return view('admin.briefings', ['briefings' => Briefing::latest('id')->paginate(20)]);
    }

    public function store(Request $request)
    {
        $this->allow($request);
        $briefing = Briefing::create($request->validate([
            'title_ru' => 'required|string|max:255',
            'title_kz' => 'required|string|max:255',
            'content_ru' => 'required|string|max:20000',
            'content_kz' => 'required|string|max:20000',
            'valid_days' => 'nullable|integer|min:1|max:3650',
        ]));

        SendPush::toAll(['ru' => 'Новый инструктаж', 'kz' => 'Жаңа нұсқама'], ['ru' => $briefing->title_ru, 'kz' => $briefing->title_kz], 'briefings');

        return back()->with(['message' => 'Инструктаж добавлен', 'alert-type' => 'success']);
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
        $users = User::orderBy('name')->paginate(50);
        $done = $briefing->completions()->whereIn('user_id', $users->pluck('id'))
            ->orderBy('completed_at')->get()->keyBy('user_id');

        return view('admin.briefing-report', compact('briefing', 'users', 'done'));
    }

    private function allow(Request $request): void
    {
        abort_unless($request->user()->hasPermission('browse_briefing'), 403);
    }
}
