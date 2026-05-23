<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('accommodation_phones', function (Blueprint $table) {
            $table->id();
            $table->foreignId('accommodation_page_id')
                ->constrained('accommodation_pages')
                ->cascadeOnDelete();
            $table->string('phone');
            $table->integer('sort_order')->default(0); 
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('accommodation_phones');
    }
};
