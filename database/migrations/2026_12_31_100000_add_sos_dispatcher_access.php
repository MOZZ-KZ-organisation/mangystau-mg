<?php

use Illuminate\Database\Migrations\Migration;
use TCG\Voyager\Models\Menu;
use TCG\Voyager\Models\MenuItem;
use TCG\Voyager\Models\Permission;
use TCG\Voyager\Models\Role;

/** Право и пункт меню SOS. Только добавляет: остальные права ролей не меняются, можно повторить */
return new class extends Migration
{
    public function up(): void
    {
        $permission = Permission::firstOrCreate(['key' => 'browse_sos'], ['table_name' => null]);
        foreach (Role::whereIn('name', ['admin', 'it', 'dispatcher'])->get() as $role) {
            $role->permissions()->syncWithoutDetaching([$permission->id]);
        }
        if ($menu = Menu::where('name', 'admin')->first()) {
            MenuItem::firstOrCreate(
                ['menu_id' => $menu->id, 'route' => 'admin.sos'],
                ['title' => 'SOS', 'url' => '', 'target' => '_self', 'icon_class' => 'voyager-warning', 'order' => 99]
            );
        }
    }

    public function down(): void
    {
        MenuItem::where('route', 'admin.sos')->delete();
        Permission::where('key', 'browse_sos')->get()->each(function (Permission $permission) {
            $permission->roles()->detach();
            $permission->delete();
        });
    }
};
