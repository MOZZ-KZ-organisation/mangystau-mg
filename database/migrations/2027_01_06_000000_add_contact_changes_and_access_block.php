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
    private const PAGES = [
        'browse_contact_changes' => ['admin.contact-changes', 'Контакты', 'voyager-telephone', 109],
        'browse_employee_access' => ['admin.employee-access', 'Доступ сотрудников', 'voyager-lock', 110],
    ];

    public function up(): void
    {
        if (! Schema::hasColumn('users', 'access_blocked_at')) {
            Schema::table('users', fn (Blueprint $table) => $table->timestamp('access_blocked_at')->nullable());
        }
        if (! Schema::hasTable('contact_changes')) {
            Schema::create('contact_changes', function (Blueprint $table) {
                $table->id();
                $table->foreignId('user_id')->constrained()->cascadeOnDelete();
                // Пустое поле не меняется
                $table->string('phone', 20)->nullable();
                $table->string('email')->nullable();
                $table->string('status', 20)->default('pending')->index();
                $table->foreignId('decided_by')->nullable()->constrained('users')->nullOnDelete();
                $table->timestamp('decided_at')->nullable();
                $table->timestamps();
            });
        }

        $menu = Menu::where('name', 'admin')->first();
        foreach (self::PAGES as $key => [$route, $title, $icon, $order]) {
            $permission = Permission::firstOrCreate(['key' => $key], ['table_name' => null]);
            foreach (Role::whereIn('name', ['admin', 'it', 'hr'])->get() as $role) {
                $role->permissions()->syncWithoutDetaching([$permission->id]);
            }
            if ($menu) {
                MenuItem::firstOrCreate(
                    ['menu_id' => $menu->id, 'route' => $route],
                    ['title' => $title, 'url' => '', 'target' => '_self', 'icon_class' => $icon, 'order' => $order]
                );
            }
        }
    }

    public function down(): void
    {
        MenuItem::whereIn('route', array_column(self::PAGES, 0))->delete();
        Permission::whereIn('key', array_keys(self::PAGES))->get()->each(function (Permission $permission) {
            $permission->roles()->detach();
            $permission->delete();
        });
        Schema::dropIfExists('contact_changes');
        if (Schema::hasColumn('users', 'access_blocked_at')) {
            Schema::table('users', fn (Blueprint $table) => $table->dropColumn('access_blocked_at'));
        }
    }
};
