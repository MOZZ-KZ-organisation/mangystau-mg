<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('news_reads', function (Blueprint $t) {
            $t->id();
            $t->unsignedBigInteger('news_post_id');
            $t->unsignedBigInteger('user_id');
            $t->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('news_reads');
    }
};
