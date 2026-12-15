<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('verification_results', function (Blueprint $table) {
            $table->id();

            $table->foreignUuid('session_id')
                ->constrained('verification_sessions')
                ->cascadeOnDelete();

            // approved | rejected | review
            $table->string('decision');

            // Per-check breakdown.
            $table->boolean('ocr_ok')->default(false);
            $table->boolean('verificamex_valid')->default(false);
            $table->json('verificamex_result')->nullable();
            $table->decimal('face_score', 5, 4)->nullable();
            $table->boolean('face_matched')->default(false);
            $table->boolean('liveness_ok')->default(false);

            // Machine-readable reasons for the decision (esp. on failure).
            $table->json('reason_codes')->nullable();

            $table->timestamps();

            $table->unique('session_id');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('verification_results');
    }
};
