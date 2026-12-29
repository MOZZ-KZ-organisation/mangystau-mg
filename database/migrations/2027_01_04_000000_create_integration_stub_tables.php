<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasTable('push_tokens')) {
            Schema::create('push_tokens', function (Blueprint $table) {
                $table->id();
                $table->unsignedBigInteger('user_id')->index();
                $table->string('token', 500);
                $table->char('token_hash', 64)->unique();
                $table->string('platform', 10);
                $table->timestamps();
            });
        }
        if (! Schema::hasTable('edo_acknowledgements')) {
            Schema::create('edo_acknowledgements', function (Blueprint $table) {
                $table->id();
                $table->unsignedBigInteger('user_id');
                $table->string('document_id', 100);
                $table->timestamp('acknowledged_at');
                $table->unique(['user_id', 'document_id']);
            });
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('edo_acknowledgements');
        Schema::dropIfExists('push_tokens');
    }
};
