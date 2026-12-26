<?php

use Illuminate\Database\Migrations\Migration;
use TCG\Voyager\Models\Menu;
use TCG\Voyager\Models\MenuItem;
use TCG\Voyager\Models\Permission;
use TCG\Voyager\Models\Role;

/** Только добавляет право и пункт меню. CabinetRolesSeeder затёр бы права, изменённые в админке */
return new class extends Migration
{
    public function up(): void
    {
        $permission = Permission::firstOrCreate(['key' => 'browse_employee_requests'], ['table_name' => null]);
        foreach (Role::whereIn('name', ['admin', 'it', 'hr'])->get() as $role) {
            $role->permissions()->syncWithoutDetaching([$permission->id]);
        }
        if ($menu = Menu::where('name', 'admin')->first()) {
            MenuItem::firstOrCreate(
                ['menu_id' => $menu->id, 'route' => 'admin.employee-requests'],
                ['title' => 'Заявки', 'url' => '', 'target' => '_self', 'icon_class' => 'voyager-documentation', 'order' => 102]
            );
        }
    }

    public function down(): void
    {
        MenuItem::where('route', 'admin.employee-requests')->delete();
        Permission::where('key', 'browse_employee_requests')->get()->each(function (Permission $permission) {
            $permission->roles()->detach();
            $permission->delete();
        });
    }
};
