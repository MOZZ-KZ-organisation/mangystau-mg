<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/** Только добавляет, можно повторить */
return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasColumn('push_tokens', 'device_id')) {
            Schema::table('push_tokens', fn (Blueprint $table) => $table->string('device_id', 36)->nullable()->index());
        }
        if (! Schema::hasColumn('push_tokens', 'locale')) {
            Schema::table('push_tokens', fn (Blueprint $table) => $table->string('locale', 2)->default('ru'));
        }
    }

    public function down(): void
    {
        Schema::table('push_tokens', fn (Blueprint $table) => $table->dropIndex(['device_id']));
        Schema::table('push_tokens', fn (Blueprint $table) => $table->dropColumn(['device_id', 'locale']));
    }
};
