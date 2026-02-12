<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('support_message_media', function (Blueprint $t) {
            $t->id();
            $t->foreignId('support_message_id')
                ->constrained()->onDelete('cascade');
            $t->string('type');
            $t->string('path');
            $t->string('mime')->nullable();
            $t->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('support_message_media');
    }
};
