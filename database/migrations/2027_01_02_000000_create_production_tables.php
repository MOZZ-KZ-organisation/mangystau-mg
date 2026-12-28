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
        if (! Schema::hasTable('production_sites')) {
            Schema::create('production_sites', function (Blueprint $table) {
                $table->id();
                $table->string('name_ru', 150);
                $table->string('name_kz', 150);
                $table->boolean('is_active')->default(true);
                $table->timestamps();
            });
        }
        if (! Schema::hasTable('production_records')) {
            Schema::create('production_records', function (Blueprint $table) {
                $table->id();
                $table->foreignId('production_site_id')->constrained();
                $table->date('date')->index();
                // Тонны нефти за сутки
                $table->decimal('oil_plan', 9, 2)->nullable();
                $table->decimal('oil_fact', 9, 2);
                $table->timestamps();
                $table->unique(['production_site_id', 'date']);
            });
        }

        $permission = Permission::firstOrCreate(['key' => 'browse_production'], ['table_name' => null]);
        foreach (Role::whereIn('name', ['admin', 'it', 'dispatcher'])->get() as $role) {
            $role->permissions()->syncWithoutDetaching([$permission->id]);
        }
        if ($menu = Menu::where('name', 'admin')->first()) {
            MenuItem::firstOrCreate(
                ['menu_id' => $menu->id, 'route' => 'admin.production'],
                ['title' => 'Суточная добыча', 'url' => '', 'target' => '_self', 'icon_class' => 'voyager-bar-chart', 'order' => 108]
            );
        }
    }

    public function down(): void
    {
        MenuItem::where('route', 'admin.production')->delete();
        Permission::where('key', 'browse_production')->get()->each(function (Permission $permission) {
            $permission->roles()->detach();
            $permission->delete();
        });
        Schema::dropIfExists('production_records');
        Schema::dropIfExists('production_sites');
    }
};
