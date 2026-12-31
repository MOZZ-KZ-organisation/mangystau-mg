<?php

namespace App\Http\Controllers;

use App\Models\ScannerGrant;
use App\Models\Terminal;
use App\Models\TerminalEvent;
use App\Models\User;
use App\Models\UserDevice;
use Carbon\CarbonImmutable;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;

/** ИТ-служба: планшеты, доступ к сканеру в приложении, журнал проходов и обедов, блокировка пропусков */
class TerminalAdminController extends Controller
{
    public function index(Request $request)
    {
        $this->allow($request);
        $onlyProblems = $request->boolean('problems');

        return view('admin.terminals', [
            'terminals' => Terminal::orderBy('name')->get(),
            'blocked' => User::whereNotNull('pass_blocked_at')->orderBy('name')->get(),
            'onlyProblems' => $onlyProblems,
            'grants' => ScannerGrant::with('terminal', 'user')->activeAt(now())->whereHas('user')->get()
                ->sortBy(fn (ScannerGrant $grant) => [$grant->terminal->name, $grant->user->name]),
            // Без связи человека уже пропустили или накормили, а код оказался негодным
            'events' => TerminalEvent::with('terminal', 'user', 'scanner')
                ->when($onlyProblems, fn ($q) => $q->where('is_offline', true)->where('result', '!=', TerminalEvent::ACCEPTED))
                ->latest('scanned_at')->latest('id')->paginate(50)->withQueryString(),
        ]);
    }

    public function store(Request $request)
    {
        $this->allow($request);
        $data = $request->validate([
            'name' => 'required|string|max:100',
            'type' => ['required', Rule::in(array_keys(Terminal::TYPES))],
        ]);

        return $this->showCode(Terminal::create($data));
    }

    public function code(Request $request, Terminal $terminal)
    {
        $this->allow($request);

        return $this->showCode($terminal);
    }

    public function toggle(Request $request, Terminal $terminal)
    {
        $this->allow($request);
        // После блокировки планшету нужен новый код: украденный сам не заработает
        $terminal->update($terminal->blocked_at
            ? ['blocked_at' => null]
            : ['blocked_at' => now(), 'token_hash' => null, 'code_hash' => null, 'code_expires_at' => null]);

        return $this->saved($terminal->blocked_at ? 'Планшет заблокирован' : 'Планшет разблокирован, получите для него новый код');
    }

    public function clearance(Request $request, Terminal $terminal)
    {
        $this->allow($request);
        $data = $request->validate(['clearance_rule' => ['required', Rule::in(array_keys(Terminal::CLEARANCE_RULES))]]);
        abort_unless($terminal->type === 'gate', 404);
        $terminal->update($data);

        return $this->saved("Допуск к смене, {$terminal->name}: " . mb_strtolower(Terminal::CLEARANCE_RULES[$terminal->clearance_rule]));
    }

    public function changePass(Request $request)
    {
        $this->allow($request);
        $data = $request->validate([
            'employee_number' => 'required|string|exists:users,employee_number',
            'action' => 'required|in:block,unblock,lost',
        ], ['employee_number.*' => 'Сотрудник с таким табельным номером не найден']);
        $user = User::where('employee_number', $data['employee_number'])->firstOrFail();

        if ($data['action'] === 'lost') {
            DB::transaction(function () use ($user) {
                UserDevice::where('user_id', $user->id)->get()->each->revoke();
                $user->tokens()->delete();
            });

            return $this->saved("Телефоны отвязаны: {$user->name}. Для входа нужна новая активация");
        }
        if ($data['action'] === 'unblock' && $user->access_blocked_at) {
            return back()->withErrors('Доступ сотрудника закрыт полностью. Его открывают в разделе «Доступ сотрудников»')->withInput();
        }
        $user->forceFill(['pass_blocked_at' => $data['action'] === 'block' ? now() : null])->save();

        return $this->saved(($data['action'] === 'block' ? 'Пропуск заблокирован: ' : 'Пропуск разблокирован: ') . $user->name);
    }

    public function grant(Request $request)
    {
        $this->allow($request);
        $data = $request->validate([
            'scanner_number' => 'required|string|exists:users,employee_number',
            // С телефона киоск не открыть: на нём сотрудник смотрит только свои данные
            'terminal_id' => ['required', 'integer', Rule::exists('terminals', 'id')->whereNot('type', 'kiosk')],
            'until' => 'nullable|date_format:Y-m-d|after_or_equal:today|before:2038-01-01',
        ], [
            'scanner_number.*' => 'Сотрудник с таким табельным номером не найден',
            'terminal_id.*' => 'Выберите место',
            'until.*' => 'Срок доступа должен быть не раньше сегодняшнего дня',
        ]);
        $users = User::where('employee_number', $data['scanner_number'])->limit(2)->get();
        if ($users->count() > 1) {
            return back()->withInput()->withErrors('Этот табельный номер есть у нескольких сотрудников. Сначала исправьте его');
        }

        $user = $users->first();
        // Указанный день входит в срок
        $endsAt = isset($data['until']) ? CarbonImmutable::parse($data['until'])->addDay() : null;
        $current = ScannerGrant::where('terminal_id', $data['terminal_id'])->where('user_id', $user->id)->activeAt(now())->first();
        $current
            ? $current->update(['ends_at' => $endsAt])
            : ScannerGrant::create(['terminal_id' => $data['terminal_id'], 'user_id' => $user->id, 'starts_at' => now(), 'ends_at' => $endsAt]);

        return $this->saved("Доступ к сканеру выдан: {$user->name}");
    }

    public function endGrant(Request $request, ScannerGrant $grant)
    {
        $this->allow($request);
        if (! $grant->ends_at?->isPast()) {
            $grant->update(['ends_at' => now()]);
        }

        return $this->saved('Доступ к сканеру снят');
    }

    private function showCode(Terminal $terminal)
    {
        if ($terminal->blocked_at) {
            return back()->withErrors('Сначала разблокируйте планшет');
        }

        return redirect()->route('admin.terminals')->with('terminal_code', ['name' => $terminal->name, 'code' => $terminal->newCode()]);
    }

    private function saved(string $message)
    {
        return back()->with(['message' => $message, 'alert-type' => 'success']);
    }

    private function allow(Request $request): void
    {
        abort_unless($request->user()->hasPermission('browse_terminals'), 403);
    }
}
