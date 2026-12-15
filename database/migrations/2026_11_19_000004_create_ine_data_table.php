<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('ine_data', function (Blueprint $table) {
            $table->id();

            $table->foreignUuid('session_id')
                ->constrained('verification_sessions')
                ->cascadeOnDelete();

            // The full extracted field set. Sensitive PII, so the model
            // casts this as an encrypted array.
            $table->text('fields');

            $table->timestamps();

            $table->unique('session_id');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('ine_data');
    }
};
