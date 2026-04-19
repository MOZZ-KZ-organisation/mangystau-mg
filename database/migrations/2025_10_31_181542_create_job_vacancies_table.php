<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('job_vacancies', function (Blueprint $table) {
            $table->id();
            $table->string('title_ru');
            $table->string('title_kz')->nullable();
            $table->text('description_ru')->nullable();
            $table->text('description_kz')->nullable();
            $table->unsignedBigInteger('salary')->nullable();
            $table->string('employment_type')->nullable(); // Полная / Частичная
            $table->string('schedule')->nullable(); // Гибкий, Сменный
            $table->string('work_hours')->nullable(); // например, "11-12"
            $table->string('payment_frequency')->nullable(); // "2 раза в месяц"
            $table->string('experience')->nullable(); // "Без опыта", "1 год"
            $table->boolean('medical_book_required')->default(false);
            $table->string('phone')->nullable();
            $table->unsignedBigInteger('views_count')->default(0);
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('job_vacancies');
    }
};
