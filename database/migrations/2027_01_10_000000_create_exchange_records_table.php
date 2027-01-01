<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
use TCG\Voyager\Models\Menu;
use TCG\Voyager\Models\MenuItem;
use TCG\Voyager\Models\Permission;
use TCG\Voyager\Models\Role;

/** Только добавляет. Каждый шаг можно повторить */
return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasTable('exchange_records')) {
            Schema::create('exchange_records', function (Blueprint $table) {
                $table->id();
                $table->string('system', 20);
                // out — из приложения, in — в приложение
                $table->string('direction', 3);
                $table->string('kind', 30);
                $table->unsignedBigInteger('subject_id');
                $table->string('status', 10);
                $table->unsignedSmallInteger('attempts')->default(0);
                $table->dateTime('next_attempt_at')->nullable();
                $table->dateTime('sent_at')->nullable();
                $table->string('error', 300)->nullable();
                $table->timestamps();
                // Одна запись передаётся один раз
                $table->unique(['system', 'kind', 'subject_id']);
                $table->index(['status', 'next_attempt_at']);
            });
        }

        $permission = Permission::firstOrCreate(['key' => 'browse_exchange_log'], ['table_name' => null]);
        foreach (Role::whereIn('name', ['admin', 'it'])->get() as $role) {
            $role->permissions()->syncWithoutDetaching([$permission->id]);
        }
        if ($menu = Menu::where('name', 'admin')->first()) {
            MenuItem::firstOrCreate(
                ['menu_id' => $menu->id, 'route' => 'admin.exchange-log'],
                ['title' => 'Журнал обменов', 'url' => '', 'target' => '_self', 'icon_class' => 'voyager-refresh', 'order' => 114]
            );
        }
    }

    public function down(): void
    {
        MenuItem::where('route', 'admin.exchange-log')->delete();
        Permission::where('key', 'browse_exchange_log')->get()->each(function (Permission $permission) {
            $permission->roles()->detach();
            $permission->delete();
        });
        Schema::dropIfExists('exchange_records');
    }
};
