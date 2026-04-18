<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('posts', function (Blueprint $table) {
            $table->id();
            $table->string('title_ru');
            $table->string('title_kz')->nullable();
            $table->text('body_ru');
            $table->text('body_kz')->nullable();
            $table->string('author')->nullable();
            $table->timestamp('published_at')->nullable();
            $table->timestamps();
            $table->index('title_ru');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('posts');
    }
};
