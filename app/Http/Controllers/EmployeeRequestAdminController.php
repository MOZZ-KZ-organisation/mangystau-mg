<?php

namespace App\Http\Controllers;

use App\Models\EmployeeRequest;
use App\Models\Subdivision;
use App\Models\User;
use Illuminate\Http\Request;

/** Кабинет кадров: просмотр заявок и назначение руководителей */
class EmployeeRequestAdminController extends Controller
{
    public function index(Request $request)
    {
        $this->allow($request);
        $status = array_key_exists((string) $request->query('status'), EmployeeRequest::STATUSES) ? $request->query('status') : null;

        return view('admin.employee-requests', [
            'status' => $status,
            'requests' => EmployeeRequest::with('user.subdivision', 'decider')
                ->when($status, fn ($q) => $q->where('status', $status))
                ->latest('id')->paginate(50)->withQueryString(),
        ]);
    }

    public function managers(Request $request)
    {
        $this->allow($request);

        return view('admin.managers', [
            'subdivisions' => Subdivision::with('manager')->orderBy('name_ru')->get(),
            'personal' => User::with('manager')->whereNotNull('manager_id')->orderBy('name')->paginate(50),
        ]);
    }

    public function setSubdivisionManager(Request $request, Subdivision $subdivision)
    {
        $this->allow($request);
        $subdivision->update(['manager_id' => $this->manager($request)?->id]);

        return $this->saved();
    }

    public function setPersonalManager(Request $request)
    {
        $this->allow($request);
        $request->validate(['employee_number' => 'required|string|exists:users,employee_number'], [
            'employee_number.*' => 'Сотрудник с таким табельным номером не найден',
        ]);
        $user = User::where('employee_number', $request->input('employee_number'))->firstOrFail();
        $manager = $this->manager($request);
        if ($manager?->is($user)) {
            return back()->withErrors('Сотрудник не может согласовывать свои заявки')->withInput();
        }
        $user->forceFill(['manager_id' => $manager?->id])->save();

        return $this->saved();
    }

    private function manager(Request $request): ?User
    {
        $request->validate(['manager_number' => 'nullable|string|exists:users,employee_number'], [
            'manager_number.*' => 'Руководитель с таким табельным номером не найден',
        ]);

        return $request->filled('manager_number')
            ? User::where('employee_number', $request->input('manager_number'))->first()
            : null;
    }

    private function saved()
    {
        return back()->with(['message' => 'Сохранено', 'alert-type' => 'success']);
    }

    private function allow(Request $request): void
    {
        abort_unless($request->user()->hasPermission('browse_employee_requests'), 403);
    }
}
