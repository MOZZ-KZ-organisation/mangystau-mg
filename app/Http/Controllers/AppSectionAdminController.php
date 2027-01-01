<?php

namespace App\Http\Controllers;

use App\Support\AppSections;
use App\Support\Audit;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use TCG\Voyager\Models\Role;

/** ИТ-служба: какие разделы приложения видит каждая роль */
class AppSectionAdminController extends Controller
{
    public function index(Request $request)
    {
        $this->allow($request);
        $role = Role::find($request->query('role')) ?? Role::where('name', 'user')->first() ?? Role::orderBy('id')->firstOrFail();

        return view('admin.app-sections', [
            'roles' => Role::orderBy('id')->get(),
            'role' => $role,
            'hidden' => $this->hidden($role),
            // Сколько разделов закрыто у каждой роли
            'counts' => DB::table('role_hidden_sections')->whereIn('section', array_keys(AppSections::ALL))
                ->selectRaw('role_id, count(*) as total')->groupBy('role_id')->pluck('total', 'role_id'),
        ]);
    }

    public function update(Request $request, Role $role)
    {
        $this->allow($request);
        $data = $request->validate([
            'open' => 'array',
            'open.*' => ['string', Rule::in(array_keys(AppSections::ALL))],
        ]);
        $before = $this->hidden($role);
        $after = array_values(array_diff(array_keys(AppSections::ALL), $data['open'] ?? []));
        $closed = array_values(array_diff($after, $before));
        $opened = array_values(array_diff($before, $after));

        if ($closed || $opened) {
            DB::transaction(function () use ($role, $closed, $opened) {
                DB::table('role_hidden_sections')->where('role_id', $role->id)->whereIn('section', $opened)->delete();
                DB::table('role_hidden_sections')->insertOrIgnore(
                    array_map(fn (string $section) => ['role_id' => $role->id, 'section' => $section], $closed)
                );
            });
            Audit::write('app_sections_changed', 'Role:' . $role->id, array_filter(['closed' => $closed, 'opened' => $opened]));
        }

        return redirect()->route('admin.app-sections', ['role' => $role->id])
            ->with(['message' => "Разделы сохранены: {$role->display_name}", 'alert-type' => 'success']);
    }

    private function hidden(Role $role): array
    {
        return DB::table('role_hidden_sections')->where('role_id', $role->id)
            ->whereIn('section', array_keys(AppSections::ALL))->pluck('section')->all();
    }

    private function allow(Request $request): void
    {
        abort_unless($request->user()->hasPermission('browse_app_sections'), 403);
    }
}
