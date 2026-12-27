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
        if (! Schema::hasTable('ppe_types')) {
            Schema::create('ppe_types', function (Blueprint $table) {
                $table->id();
                $table->string('name_ru', 150);
                $table->string('name_kz', 150);
                // Пусто — до износа
                $table->unsignedSmallInteger('months')->nullable();
                $table->boolean('is_active')->default(true);
                $table->timestamps();
            });
        }
        if (! Schema::hasTable('ppe_issues')) {
            Schema::create('ppe_issues', function (Blueprint $table) {
                $table->id();
                // Без внешнего ключа: учёт остаётся и после удаления сотрудника
                $table->unsignedBigInteger('user_id')->index();
                $table->foreignId('ppe_type_id')->constrained();
                $table->string('size', 20)->nullable();
                $table->unsignedSmallInteger('quantity')->default(1);
                $table->date('issued_at');
                $table->date('replace_at')->nullable()->index();
                // Сдано, списано или заменено. Записи не удаляем
                $table->date('closed_at')->nullable();
                $table->unsignedBigInteger('issued_by')->nullable();
                $table->timestamps();
            });
        }

        $permission = Permission::firstOrCreate(['key' => 'browse_ppe'], ['table_name' => null]);
        foreach (Role::whereIn('name', ['admin', 'it', 'safety'])->get() as $role) {
            $role->permissions()->syncWithoutDetaching([$permission->id]);
        }
        if ($menu = Menu::where('name', 'admin')->first()) {
            MenuItem::firstOrCreate(
                ['menu_id' => $menu->id, 'route' => 'admin.ppe'],
                ['title' => 'СИЗ', 'url' => '', 'target' => '_self', 'icon_class' => 'voyager-umbrella', 'order' => 105]
            );
        }
    }

    public function down(): void
    {
        MenuItem::where('route', 'admin.ppe')->delete();
        Permission::where('key', 'browse_ppe')->get()->each(function (Permission $permission) {
            $permission->roles()->detach();
            $permission->delete();
        });
        Schema::dropIfExists('ppe_issues');
        Schema::dropIfExists('ppe_types');
    }
};
