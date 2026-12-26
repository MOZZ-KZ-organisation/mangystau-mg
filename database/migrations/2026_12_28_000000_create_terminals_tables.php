<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
use TCG\Voyager\Models\Menu;
use TCG\Voyager\Models\MenuItem;
use TCG\Voyager\Models\Permission;
use TCG\Voyager\Models\Role;

/**
 * Только добавляет: существующие данные и права не меняются.
 * MariaDB не отменяет созданные таблицы при ошибке, поэтому каждый шаг можно повторить.
 * Время хранится в DATETIME: обязательный TIMESTAMP в MariaDB 10.6 сам меняется при обновлении строки.
 */
return new class extends Migration
{
    public function up(): void
    {
        $this->createTable('terminals', function (Blueprint $table) {
            $table->id();
            $table->string('name', 100);
            $table->string('type', 20);
            // Одноразовый код, который вводят на планшете; потом планшет работает по токену
            $table->string('code_hash', 64)->nullable()->unique();
            $table->timestamp('code_expires_at')->nullable();
            $table->string('token_hash', 64)->nullable()->unique();
            $table->timestamp('last_seen_at')->nullable();
            $table->timestamp('blocked_at')->nullable();
            $table->timestamps();
        });

        $this->createTable('terminal_events', function (Blueprint $table) {
            $table->id();
            $table->foreignId('terminal_id')->constrained();
            // Номер от планшета: повторная отправка не создаёт вторую запись
            $table->uuid('event_id');
            // Без внешнего ключа: журнал остаётся и после удаления сотрудника
            $table->unsignedBigInteger('user_id')->nullable()->index();
            $table->string('direction', 3)->nullable();
            $table->string('result', 20)->index();
            // Планшет решил сам, без связи: человек уже прошёл или пообедал
            $table->boolean('is_offline');
            // «сотрудник:дата смены» только у выданных обедов, поэтому второй обед база не примет
            $table->string('meal_key', 40)->nullable()->unique();
            $table->dateTime('scanned_at')->index();
            $table->timestamp('created_at')->nullable();
            $table->unique(['terminal_id', 'event_id']);
        });

        // Таблица могла остаться от прерванного запуска с прежним типом
        Schema::table('terminal_events', fn (Blueprint $table) => $table->dateTime('scanned_at')->change());

        $this->createTable('revoked_qr_keys', function (Blueprint $table) {
            $table->string('qr_key', 43)->primary();
            $table->dateTime('revoked_at');
            // После этого срока код и так не действует
            $table->dateTime('expires_at')->index();
        });

        if (! Schema::hasColumn('user_devices', 'qr_key')) {
            Schema::table('user_devices', fn (Blueprint $table) => $table->string('qr_key', 43)->nullable());
        }
        if (! Schema::hasColumn('users', 'pass_blocked_at')) {
            Schema::table('users', fn (Blueprint $table) => $table->timestamp('pass_blocked_at')->nullable());
        }

        $permission = Permission::firstOrCreate(['key' => 'browse_terminals'], ['table_name' => null]);
        foreach (Role::whereIn('name', ['admin', 'it'])->get() as $role) {
            $role->permissions()->syncWithoutDetaching([$permission->id]);
        }
        if ($menu = Menu::where('name', 'admin')->first()) {
            MenuItem::firstOrCreate(
                ['menu_id' => $menu->id, 'route' => 'admin.terminals'],
                ['title' => 'Терминалы', 'url' => '', 'target' => '_self', 'icon_class' => 'voyager-laptop', 'order' => 103]
            );
        }
    }

    private function createTable(string $name, Closure $columns): void
    {
        if (! Schema::hasTable($name)) {
            Schema::create($name, $columns);
        }
    }

    public function down(): void
    {
        MenuItem::where('route', 'admin.terminals')->delete();
        Permission::where('key', 'browse_terminals')->get()->each(function (Permission $permission) {
            $permission->roles()->detach();
            $permission->delete();
        });
        Schema::table('users', fn (Blueprint $table) => $table->dropColumn('pass_blocked_at'));
        Schema::table('user_devices', fn (Blueprint $table) => $table->dropColumn('qr_key'));
        Schema::dropIfExists('revoked_qr_keys');
        Schema::dropIfExists('terminal_events');
        Schema::dropIfExists('terminals');
    }
};
