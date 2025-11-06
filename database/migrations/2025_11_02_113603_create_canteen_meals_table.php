<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('canteen_meals', function (Blueprint $table) {
            $table->id();
            $table->date('date'); // дата меню
            $table->enum('type', ['breakfast', 'lunch', 'dinner']);
            $table->string('meal_info')->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('canteen_meals');
    }
};
