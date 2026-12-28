<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
use TCG\Voyager\Models\Menu;
use TCG\Voyager\Models\MenuItem;
use TCG\Voyager\Models\Permission;
use TCG\Voyager\Models\Role;

/** Только добавляет. Каждый шаг можно повторить: MariaDB не отменяет созданные таблицы при ошибке */
return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasTable('map_objects')) {
            Schema::create('map_objects', function (Blueprint $table) {
                $table->id();
                $table->string('type', 20);
                $table->string('name_ru', 150);
                $table->string('name_kz', 150);
                // Адрес, как проехать, режим работы
                $table->string('description_ru', 1000)->nullable();
                $table->string('description_kz', 1000)->nullable();
                $table->string('phone', 30)->nullable();
                $table->decimal('latitude', 9, 6);
                $table->decimal('longitude', 9, 6);
                $table->boolean('is_active')->default(true);
                $table->timestamps();
            });
        }

        $permission = Permission::firstOrCreate(['key' => 'browse_map_objects'], ['table_name' => null]);
        foreach (Role::whereIn('name', ['admin', 'it', 'publisher'])->get() as $role) {
            $role->permissions()->syncWithoutDetaching([$permission->id]);
        }
        if ($menu = Menu::where('name', 'admin')->first()) {
            MenuItem::firstOrCreate(
                ['menu_id' => $menu->id, 'route' => 'admin.map-objects'],
                ['title' => 'Карта объектов', 'url' => '', 'target' => '_self', 'icon_class' => 'voyager-location', 'order' => 107]
            );
        }
    }

    public function down(): void
    {
        MenuItem::where('route', 'admin.map-objects')->delete();
        Permission::where('key', 'browse_map_objects')->get()->each(function (Permission $permission) {
            $permission->roles()->detach();
            $permission->delete();
        });
        Schema::dropIfExists('map_objects');
    }
};
