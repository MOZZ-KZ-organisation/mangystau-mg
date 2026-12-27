<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/** Только добавляет. Каждый шаг можно повторить: MariaDB не отменяет созданные таблицы при ошибке */
return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasTable('scanner_grants')) {
            Schema::create('scanner_grants', function (Blueprint $table) {
                $table->id();
                $table->foreignId('terminal_id')->constrained();
                // Без внешнего ключа: история доступа остаётся и после удаления сотрудника
                $table->unsignedBigInteger('user_id')->index();
                $table->dateTime('starts_at');
                // Пусто — без срока. Снятый доступ не удаляем, а завершаем
                $table->dateTime('ends_at')->nullable();
                $table->timestamps();
            });
        }
        if (! Schema::hasColumn('terminal_events', 'scanned_by')) {
            // Кто сканировал с телефона; у планшета пусто
            Schema::table('terminal_events', fn (Blueprint $table) => $table->unsignedBigInteger('scanned_by')->nullable());
        }
    }

    public function down(): void
    {
        Schema::table('terminal_events', fn (Blueprint $table) => $table->dropColumn('scanned_by'));
        Schema::dropIfExists('scanner_grants');
    }
};
