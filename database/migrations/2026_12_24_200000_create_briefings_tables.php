<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('briefings', function (Blueprint $table) {
            $table->id();
            $table->string('title_ru');
            $table->string('title_kz');
            $table->text('content_ru');
            $table->text('content_kz');
            $table->unsignedSmallInteger('valid_days')->nullable();
            $table->boolean('is_active')->default(true);
            $table->timestamps();
        });

        Schema::create('briefing_completions', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('briefing_id')->index();
            $table->unsignedBigInteger('user_id')->index();
            $table->timestamp('completed_at');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('briefing_completions');
        Schema::dropIfExists('briefings');
    }
};
