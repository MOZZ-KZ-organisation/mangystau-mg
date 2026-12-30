<?php

namespace App\Http\Controllers;

use App\Models\Subdivision;
use App\Models\User;
use Illuminate\Http\Request;

/** Кадры и ИТ: закрыть вход уволенному сотруднику или вернуть его */
class EmployeeAccessAdminController extends Controller
{
    public function index(Request $request)
    {
        $this->allow($request);

        return view('admin.employee-access', [
            'blocked' => User::with('subdivision')->whereNotNull('access_blocked_at')->latest('access_blocked_at')->paginate(50),
        ]);
    }

    public function change(Request $request)
    {
        $this->allow($request);
        $data = $request->validate([
            'employee_number' => 'required|string|exists:users,employee_number',
            'action' => 'required|in:block,unblock',
        ], ['employee_number.*' => 'Сотрудник с таким табельным номером не найден']);
        $users = User::where('employee_number', $data['employee_number'])->limit(2)->get();
        if ($users->count() > 1) {
            return $this->refuse('Этот табельный номер записан у нескольких сотрудников. Сначала исправьте его');
        }
        $user = $users->first();
        if ($user->is($request->user())) {
            return $this->refuse('Нельзя изменить свой доступ');
        }
        // Иначе кадры могли бы закрыть админку ИТ-службе
        if ($user->hasPermission('browse_admin') && ! $request->user()->hasRole(['admin', 'it'])) {
            return $this->refuse('Доступ сотрудников админ-панели меняет ИТ-служба');
        }

        if ($data['action'] === 'unblock') {
            $user->unblockAccess();

            return $this->saved("Доступ открыт: {$user->name}. Для входа нужна новая активация");
        }
        $user->blockAccess();
        $isManager = Subdivision::where('manager_id', $user->id)->exists() || User::where('manager_id', $user->id)->exists();

        return $this->saved("Доступ закрыт: {$user->name}" . ($isManager
            ? '. Сотрудник согласовывал заявки: назначьте другого руководителя в разделе «Заявки»' : ''));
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
        abort_unless($request->user()->hasPermission('browse_employee_access'), 403);
    }
}
