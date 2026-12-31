<?php

namespace App\Http\Controllers;

use App\Jobs\SendPush;
use App\Models\MedicalExam;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

/** Кадры и охрана труда: до какого дня сотруднику нужно пройти периодический медосмотр */
class MedicalExamAdminController extends Controller
{
    private const MAX_NUMBERS = 500;

    public function index(Request $request)
    {
        $this->allow($request);
        $filters = $request->validate([
            'number' => 'nullable|string|max:50',
            'show' => 'nullable|in:due',
        ]);
        // Уволенных не приглашаем
        $working = fn () => MedicalExam::with('user.subdivision')->whereHas('user', fn ($q) => $q->whereNull('access_blocked_at'));
        $due = fn ($q) => $q->where('due_at', '<=', today()->addDays(MedicalExam::SOON_DAYS)->toDateString());

        return view('admin.medical-exams', [
            'number' => $filters['number'] ?? null,
            'show' => $filters['show'] ?? null,
            'dueCount' => $working()->where($due)->count(),
            'exams' => $working()
                ->when($filters['number'] ?? null, fn ($q, $number) => $q->whereHas('user', fn ($q) => $q->where('employee_number', $number)))
                ->when($filters['show'] ?? null, $due)
                ->orderBy('due_at')->orderBy('id')->paginate(50)->withQueryString(),
        ]);
    }

    /** Осмотр часто проходят всей бригадой, поэтому один срок можно указать сразу многим */
    public function store(Request $request)
    {
        $this->allow($request);
        $data = $request->validate([
            'numbers' => 'required|string|max:20000',
            'passed_at' => 'nullable|date_format:Y-m-d|after:2000-01-01|before_or_equal:today',
            'due_at' => 'required|date_format:Y-m-d|after:2000-01-01|before:2100-01-01' . ($request->filled('passed_at') ? '|after:passed_at' : ''),
        ], [
            'numbers.*' => 'Укажите табельные номера',
            'passed_at.*' => 'Дата осмотра не может быть позже сегодняшнего дня',
            'due_at.*' => 'Укажите срок следующего осмотра. Он должен быть позже даты пройденного',
        ]);
        $numbers = collect(preg_split('/[\s,;]+/u', $data['numbers'], -1, PREG_SPLIT_NO_EMPTY))->unique()->values();
        if ($numbers->isEmpty() || $numbers->count() > self::MAX_NUMBERS) {
            return $this->refuse('Укажите от 1 до ' . self::MAX_NUMBERS . ' табельных номеров');
        }
        $users = User::whereIn('employee_number', $numbers)->get(['id', 'employee_number', 'access_blocked_at']);
        $known = $users->countBy('employee_number');
        // Ничего не сохраняем, пока в списке есть ошибка: иначе её легко не заметить
        if ($missing = $numbers->reject(fn ($number) => $known->has($number))->implode(', ')) {
            return $this->refuse("Не найдены сотрудники: $missing");
        }
        if ($repeated = $known->filter(fn ($count) => $count > 1)->keys()->implode(', ')) {
            return $this->refuse("Эти номера есть у нескольких сотрудников, сначала исправьте их: $repeated");
        }

        $changed = DB::transaction(fn () => $users->filter(function (User $user) use ($data) {
            $exam = MedicalExam::updateOrCreate(['user_id' => $user->id], ['passed_at' => $data['passed_at'] ?? null, 'due_at' => $data['due_at']]);

            return ! $user->access_blocked_at && ($exam->wasRecentlyCreated || $exam->wasChanged('due_at'));
        })->pluck('id'));
        // Дату в уведомление не пишем: его видно на заблокированном экране
        SendPush::toUsers($changed, ['ru' => 'Медосмотр', 'kz' => 'Медициналық тексеру'],
            ['ru' => 'Указан срок вашего медосмотра', 'kz' => 'Медициналық тексеруден өту мерзіміңіз көрсетілді'], 'medicalExam');

        return $this->saved("Срок сохранён. Сотрудников: {$users->count()}");
    }

    public function destroy(Request $request, MedicalExam $exam)
    {
        $this->allow($request);
        $exam->delete();

        return $this->saved('Срок убран');
    }

    private function refuse(string $message)
    {
        return back()->withErrors($message)->withInput();
    }

    private function saved(string $message)
    {
        return back()->with(['message' => $message, 'alert-type' => 'success']);
    }

    private function allow(Request $request): void
    {
        abort_unless($request->user()->hasPermission('browse_medical_exams'), 403);
    }
}
