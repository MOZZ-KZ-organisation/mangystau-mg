<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('subdivisions', function (Blueprint $table) {
            $table->foreignId('manager_id')->nullable()->index()->constrained('users')->nullOnDelete();
        });
        Schema::table('users', function (Blueprint $table) {
            // Личный руководитель важнее руководителя подразделения
            $table->foreignId('manager_id')->nullable()->index()->constrained('users')->nullOnDelete();
        });

        Schema::create('employee_requests', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->string('type', 20);
            $table->string('certificate_type', 20)->nullable();
            $table->date('start_date')->nullable();
            $table->date('end_date')->nullable();
            $table->text('comment')->nullable();
            $table->string('status', 20)->default('pending')->index();
            $table->foreignId('decided_by')->nullable()->index()->constrained('users')->nullOnDelete();
            $table->text('decision_comment')->nullable();
            $table->timestamp('decided_at')->nullable();
            // Повторная отправка после обрыва связи не создаёт вторую заявку
            $table->string('client_key', 64);
            $table->timestamps();
            $table->unique(['user_id', 'client_key']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('employee_requests');
        Schema::table('users', fn (Blueprint $table) => $table->dropConstrainedForeignId('manager_id'));
        Schema::table('subdivisions', fn (Blueprint $table) => $table->dropConstrainedForeignId('manager_id'));
    }
};
