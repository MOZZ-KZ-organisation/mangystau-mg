<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('canteen_items', function (Blueprint $table) {
            $table->id();
            $table->foreignId('canteen_meal_id')
                ->constrained()->cascadeOnDelete();
            $table->string('title_ru');
            $table->string('title_kz')->nullable();
            $table->string('weight')->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('canteen_items');
    }
};
