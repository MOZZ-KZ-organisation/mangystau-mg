<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
use TCG\Voyager\Models\Menu;
use TCG\Voyager\Models\MenuItem;
use TCG\Voyager\Models\Permission;
use TCG\Voyager\Models\Role;

/** Только добавляет. Каждый шаг можно повторить. Таблица пустая: все разделы остаются открытыми */
return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasTable('role_hidden_sections')) {
            Schema::create('role_hidden_sections', function (Blueprint $table) {
                $table->foreignId('role_id')->constrained()->cascadeOnDelete();
                $table->string('section', 40);
                $table->primary(['role_id', 'section']);
            });
        }

        $permission = Permission::firstOrCreate(['key' => 'browse_app_sections'], ['table_name' => null]);
        foreach (Role::whereIn('name', ['admin', 'it'])->get() as $role) {
            $role->permissions()->syncWithoutDetaching([$permission->id]);
        }
        if ($menu = Menu::where('name', 'admin')->first()) {
            MenuItem::firstOrCreate(
                ['menu_id' => $menu->id, 'route' => 'admin.app-sections'],
                ['title' => 'Разделы приложения', 'url' => '', 'target' => '_self', 'icon_class' => 'voyager-phone', 'order' => 113]
            );
        }
    }

    public function down(): void
    {
        MenuItem::where('route', 'admin.app-sections')->delete();
        Permission::where('key', 'browse_app_sections')->get()->each(function (Permission $permission) {
            $permission->roles()->detach();
            $permission->delete();
        });
        Schema::dropIfExists('role_hidden_sections');
    }
};
