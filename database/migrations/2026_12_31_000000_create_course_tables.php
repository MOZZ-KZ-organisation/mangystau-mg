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
        if (! Schema::hasTable('courses')) {
            Schema::create('courses', function (Blueprint $table) {
                $table->id();
                $table->string('title_ru');
                $table->string('title_kz');
                $table->text('content_ru');
                $table->text('content_kz');
                // PDF в закрытой папке: скачивает только тот, кому назначен курс
                $table->string('file_ru')->nullable();
                $table->string('file_kz')->nullable();
                $table->unsignedTinyInteger('pass_percent');
                // Пусто — бессрочно
                $table->unsignedSmallInteger('valid_days')->nullable();
                $table->boolean('for_all')->default(false);
                $table->boolean('is_active')->default(false);
                $table->timestamps();
            });
        }
        if (! Schema::hasTable('course_questions')) {
            Schema::create('course_questions', function (Blueprint $table) {
                $table->id();
                $table->foreignId('course_id')->constrained()->cascadeOnDelete();
                $table->string('text_ru', 1000);
                $table->string('text_kz', 1000);
                // [{"ru": "...", "kz": "..."}, ...]
                $table->json('options');
                // Номер правильного варианта с нуля. Сотруднику не отправляем
                $table->unsignedTinyInteger('correct');
                $table->timestamps();
            });
        }
        if (! Schema::hasTable('course_user')) {
            Schema::create('course_user', function (Blueprint $table) {
                $table->foreignId('course_id')->constrained()->cascadeOnDelete();
                $table->unsignedBigInteger('user_id')->index();
                $table->primary(['course_id', 'user_id']);
            });
        }
        if (! Schema::hasTable('course_attempts')) {
            Schema::create('course_attempts', function (Blueprint $table) {
                $table->id();
                $table->foreignId('course_id')->constrained()->cascadeOnDelete();
                // Без внешнего ключа: результат остаётся и после удаления сотрудника
                $table->unsignedBigInteger('user_id');
                $table->unsignedSmallInteger('correct');
                $table->unsignedSmallInteger('total');
                $table->boolean('is_passed');
                $table->dateTime('expires_at')->nullable();
                $table->dateTime('created_at');
                $table->index(['user_id', 'course_id']);
            });
        }

        $permission = Permission::firstOrCreate(['key' => 'browse_courses'], ['table_name' => null]);
        foreach (Role::whereIn('name', ['admin', 'it', 'training'])->get() as $role) {
            $role->permissions()->syncWithoutDetaching([$permission->id]);
        }
        if ($menu = Menu::where('name', 'admin')->first()) {
            MenuItem::firstOrCreate(
                ['menu_id' => $menu->id, 'route' => 'admin.courses'],
                ['title' => 'Обучение', 'url' => '', 'target' => '_self', 'icon_class' => 'voyager-study', 'order' => 106]
            );
        }
    }

    public function down(): void
    {
        MenuItem::where('route', 'admin.courses')->delete();
        Permission::where('key', 'browse_courses')->get()->each(function (Permission $permission) {
            $permission->roles()->detach();
            $permission->delete();
        });
        Schema::dropIfExists('course_attempts');
        Schema::dropIfExists('course_user');
        Schema::dropIfExists('course_questions');
        Schema::dropIfExists('courses');
    }
};
