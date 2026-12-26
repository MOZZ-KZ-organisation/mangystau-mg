<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('work_days', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->date('date');
            $table->string('type', 20);
            $table->boolean('is_rotation')->default(false);
            $table->time('starts_at')->nullable();
            $table->time('ends_at')->nullable();
            $table->decimal('planned_hours', 4, 1)->default(0);
            // NULL — в табеле за этот день ещё ничего нет
            $table->decimal('worked_hours', 4, 1)->nullable();
            $table->decimal('overtime_hours', 4, 1)->default(0);
            // Тестовые записи отмечены, чтобы их нельзя было принять за настоящие
            $table->boolean('is_demo')->default(false);
            $table->timestamps();
            $table->unique(['user_id', 'date']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('work_days');
    }
};
