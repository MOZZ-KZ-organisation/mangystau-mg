<?php

namespace App\Http\Controllers;

use App\Models\PpeIssue;
use App\Models\PpeType;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;

/** Охрана труда: справочник СИЗ, выдача, замена и списание */
class PpeAdminController extends Controller
{
    public function index(Request $request)
    {
        $this->allow($request);
        $filters = $request->validate([
            'number' => 'nullable|string|max:50',
            'show' => 'nullable|in:due,closed',
        ]);
        $show = $filters['show'] ?? null;
        $due = fn ($q) => $q->open()->where('replace_at', '<=', today()->addDays(PpeIssue::SOON_DAYS)->toDateString());

        return view('admin.ppe', [
            'types' => PpeType::orderBy('name_ru')->get(),
            'number' => $filters['number'] ?? null,
            'show' => $show,
            'dueCount' => PpeIssue::where($due)->count(),
            'issues' => PpeIssue::with('type', 'user')
                ->when($filters['number'] ?? null, fn ($q, $number) => $q->whereIn('user_id', User::where('employee_number', $number)->select('id')))
                ->when($show === 'due', $due)
                ->when($show === 'closed', fn ($q) => $q->whereNotNull('closed_at')->latest('closed_at'))
                ->when($show !== 'closed', fn ($q) => $q->open()->orderByRaw('replace_at is null')->orderBy('replace_at'))
                ->latest('id')->paginate(50)->withQueryString(),
        ]);
    }

    public function storeType(Request $request)
    {
        $this->allow($request);
        PpeType::create($request->validate([
            'name_ru' => 'required|string|max:150',
            'name_kz' => 'required|string|max:150',
            'months' => 'nullable|integer|min:1|max:240',
        ]));

        return $this->saved('Вид СИЗ добавлен');
    }

    public function toggleType(Request $request, PpeType $type)
    {
        $this->allow($request);
        $type->update(['is_active' => ! $type->is_active]);

        return $this->saved($type->is_active ? 'Вид СИЗ снова можно выдавать' : 'Вид СИЗ скрыт из выдачи. У сотрудников он остаётся');
    }

    public function store(Request $request)
    {
        $this->allow($request);
        $data = $request->validate([
            'employee_number' => 'required|string|exists:users,employee_number',
            'ppe_type_id' => ['required', Rule::exists('ppe_types', 'id')->where('is_active', true)],
            'size' => 'nullable|string|max:20',
            'quantity' => 'required|integer|min:1|max:100',
            'issued_at' => 'required|date_format:Y-m-d|after:2000-01-01|before_or_equal:today',
            'replace_at' => 'nullable|date_format:Y-m-d|after:issued_at|before:2100-01-01',
        ], [
            'employee_number.*' => 'Сотрудник с таким табельным номером не найден',
            'ppe_type_id.*' => 'Выберите вид СИЗ',
            'quantity.*' => 'Количество — от 1 до 100',
            'issued_at.*' => 'Дата выдачи не может быть позже сегодняшнего дня',
            'replace_at.*' => 'Дата замены должна быть позже даты выдачи',
        ]);
        $users = User::where('employee_number', $data['employee_number'])->limit(2)->get();
        if ($users->count() > 1) {
            return back()->withInput()->withErrors('Этот табельный номер есть у нескольких сотрудников. Сначала исправьте его');
        }
        unset($data['employee_number']);
        $data['replace_at'] ??= PpeType::findOrFail($data['ppe_type_id'])->replaceDate($data['issued_at']);
        PpeIssue::create($data + ['user_id' => $users->first()->id, 'issued_by' => $request->user()->id]);

        return $this->saved("СИЗ выдано: {$users->first()->name}");
    }

    public function close(Request $request, PpeIssue $issue)
    {
        $this->allow($request);

        return $this->saved($this->closeOnce($issue) ? 'СИЗ списано' : 'Это СИЗ уже списано или заменено');
    }

    /** Старое списываем, такое же новое выдаём сегодня */
    public function replace(Request $request, PpeIssue $issue)
    {
        $this->allow($request);
        $isReplaced = DB::transaction(function () use ($request, $issue) {
            if (! $this->closeOnce($issue)) {
                return false;
            }
            PpeIssue::create($issue->only('user_id', 'ppe_type_id', 'size', 'quantity') + [
                'issued_at' => today()->toDateString(),
                'replace_at' => $issue->type->replaceDate(today()->toDateString()),
                'issued_by' => $request->user()->id,
            ]);

            return true;
        });

        return $this->saved($isReplaced ? 'СИЗ заменено' : 'Это СИЗ уже списано или заменено');
    }

    /** Двойное нажатие не должно выдать второй комплект */
    private function closeOnce(PpeIssue $issue): bool
    {
        return DB::transaction(function () use ($issue) {
            $fresh = PpeIssue::whereKey($issue->id)->lockForUpdate()->first();

            return $fresh && ! $fresh->closed_at && $fresh->update(['closed_at' => today()->toDateString()]);
        });
    }

    private function saved(string $message)
    {
        return back()->with(['message' => $message, 'alert-type' => 'success']);
    }

    private function allow(Request $request): void
    {
        abort_unless($request->user()->hasPermission('browse_ppe'), 403);
    }
}
