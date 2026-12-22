<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('verification_results', function (Blueprint $table) {
            $table->boolean('qr_present')->default(false)->after('liveness_ok');
            $table->json('qr_result')->nullable()->after('qr_present');
        });
    }

    public function down(): void
    {
        Schema::table('verification_results', function (Blueprint $table) {
            $table->dropColumn(['qr_present', 'qr_result']);
        });
    }
};
