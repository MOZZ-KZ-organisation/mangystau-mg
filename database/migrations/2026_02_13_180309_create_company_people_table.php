<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('company_persons', function (Blueprint $table) {
            $table->id();
            $table->enum('category', [
                'management',
                'department_heads'
            ]);
            $table->string('full_name');
            $table->string('position_ru');
            $table->string('position_kz');
            $table->string('photo')->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('company_persons');
    }
};
