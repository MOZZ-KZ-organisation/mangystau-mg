<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('council_members', function (Blueprint $table) {
            $table->id();
            $table->string('name');
            $table->string('position_ru');
            $table->string('position_kz')->nullable();
            $table->string('image')->nullable();
            $table->text('contacts')->nullable();
            $table->enum('type', ['main_chairman', 'field_chairman', 'member'])
                  ->default('member');
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('council_members');
    }
};
