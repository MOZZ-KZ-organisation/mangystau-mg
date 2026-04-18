<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('discounts', function (Blueprint $table) {
            $table->id();
            $table->string('title_ru');
            $table->string('title_kz')->nullable();
            $table->text('note_ru')->nullable();
            $table->text('note_kz')->nullable();
            $table->string('category')->nullable();
            $table->string('address')->nullable();
            $table->string('cities')->nullable();
            $table->boolean('is_online')->default(false);
            $table->boolean('is_offline')->default(true);
            $table->string('promo_code')->nullable();
            $table->time('daily_start')->nullable();
            $table->time('daily_end')->nullable();
            $table->date('ends_at')->nullable();
            $table->timestamps();
            $table->index('title_ru');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('discounts');
    }
};
