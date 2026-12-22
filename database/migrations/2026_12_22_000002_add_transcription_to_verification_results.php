<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('verification_results', function (Blueprint $table) {
            // Nullable: null = the phrase couldn't be checked (no transcript).
            $table->boolean('phrase_ok')->nullable()->after('qr_result');
            $table->json('transcript')->nullable()->after('phrase_ok');
        });
    }

    public function down(): void
    {
        Schema::table('verification_results', function (Blueprint $table) {
            $table->dropColumn(['phrase_ok', 'transcript']);
        });
    }
};
