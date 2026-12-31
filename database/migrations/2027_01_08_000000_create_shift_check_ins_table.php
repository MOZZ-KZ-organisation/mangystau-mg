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
        if (! Schema::hasTable('shift_check_ins')) {
            Schema::create('shift_check_ins', function (Blueprint $table) {
                $table->id();
                $table->foreignId('user_id')->constrained()->cascadeOnDelete();
                // День, к которому относится смена: у ночной отметка может быть уже после полуночи
                $table->date('date')->index();
                // Когда нажали кнопку. Когда отметка дошла до сервера — created_at: без сети это разное время
                $table->dateTime('checked_in_at');
                // Начало по графику на момент отметки: график потом могут изменить
                $table->dateTime('shift_starts_at')->nullable();
                $table->boolean('is_planned');
                $table->timestamps();
                $table->unique(['user_id', 'date']);
            });
        }

        $permission = Permission::firstOrCreate(['key' => 'browse_shift_check_ins'], ['table_name' => null]);
        foreach (Role::whereIn('name', ['admin', 'it', 'hr'])->get() as $role) {
            $role->permissions()->syncWithoutDetaching([$permission->id]);
        }
        if ($menu = Menu::where('name', 'admin')->first()) {
            MenuItem::firstOrCreate(
                ['menu_id' => $menu->id, 'route' => 'admin.shift-check-ins'],
                ['title' => 'Начало смены', 'url' => '', 'target' => '_self', 'icon_class' => 'voyager-alarm-clock', 'order' => 112]
            );
        }
    }

    public function down(): void
    {
        MenuItem::where('route', 'admin.shift-check-ins')->delete();
        Permission::where('key', 'browse_shift_check_ins')->get()->each(function (Permission $permission) {
            $permission->roles()->detach();
            $permission->delete();
        });
        Schema::dropIfExists('shift_check_ins');
    }
};
