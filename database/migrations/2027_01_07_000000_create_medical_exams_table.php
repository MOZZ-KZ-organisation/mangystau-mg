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
        if (! Schema::hasTable('medical_exams')) {
            Schema::create('medical_exams', function (Blueprint $table) {
                $table->id();
                // Одна запись на сотрудника. Результаты и диагнозы не храним
                $table->foreignId('user_id')->unique()->constrained()->cascadeOnDelete();
                $table->date('passed_at')->nullable();
                $table->date('due_at')->index();
                $table->timestamps();
            });
        }

        $permission = Permission::firstOrCreate(['key' => 'browse_medical_exams'], ['table_name' => null]);
        foreach (Role::whereIn('name', ['admin', 'it', 'safety', 'hr'])->get() as $role) {
            $role->permissions()->syncWithoutDetaching([$permission->id]);
        }
        if ($menu = Menu::where('name', 'admin')->first()) {
            MenuItem::firstOrCreate(
                ['menu_id' => $menu->id, 'route' => 'admin.medical-exams'],
                ['title' => 'Сроки медосмотров', 'url' => '', 'target' => '_self', 'icon_class' => 'voyager-calendar', 'order' => 111]
            );
        }
    }

    public function down(): void
    {
        MenuItem::where('route', 'admin.medical-exams')->delete();
        Permission::where('key', 'browse_medical_exams')->get()->each(function (Permission $permission) {
            $permission->roles()->detach();
            $permission->delete();
        });
        Schema::dropIfExists('medical_exams');
    }
};
