<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
use TCG\Voyager\Models\Menu;
use TCG\Voyager\Models\MenuItem;
use TCG\Voyager\Models\Permission;
use TCG\Voyager\Models\Role;

/** Только добавляет. Каждый шаг можно повторить: MariaDB не отменяет изменения таблиц при ошибке */
return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasColumn('terminals', 'clearance_rule')) {
            // Что делает КПП, если у сотрудника нет допуска к смене: off, warn, require
            Schema::table('terminals', fn (Blueprint $table) => $table->string('clearance_rule', 10)->default('warn'));
        }
        if (! Schema::hasColumn('terminal_events', 'decision')) {
            // Только у медпункта: allowed или denied. Диагнозы и показатели не храним
            Schema::table('terminal_events', fn (Blueprint $table) => $table->string('decision', 10)->nullable());
        }

        $permission = Permission::firstOrCreate(['key' => 'browse_medical_checks'], ['table_name' => null]);
        foreach (Role::whereIn('name', ['admin', 'it', 'safety'])->get() as $role) {
            $role->permissions()->syncWithoutDetaching([$permission->id]);
        }
        if ($menu = Menu::where('name', 'admin')->first()) {
            MenuItem::firstOrCreate(
                ['menu_id' => $menu->id, 'route' => 'admin.medical-checks'],
                ['title' => 'Медосмотры', 'url' => '', 'target' => '_self', 'icon_class' => 'voyager-heart', 'order' => 104]
            );
        }
    }

    public function down(): void
    {
        MenuItem::where('route', 'admin.medical-checks')->delete();
        Permission::where('key', 'browse_medical_checks')->get()->each(function (Permission $permission) {
            $permission->roles()->detach();
            $permission->delete();
        });
        Schema::table('terminal_events', fn (Blueprint $table) => $table->dropColumn('decision'));
        Schema::table('terminals', fn (Blueprint $table) => $table->dropColumn('clearance_rule'));
    }
};
