<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('webhook_deliveries', function (Blueprint $table) {
            $table->id();

            $table->foreignUuid('session_id')
                ->constrained('verification_sessions')
                ->cascadeOnDelete();

            // Stable id the integrator dedupes on (at-least-once delivery).
            $table->uuid('event_id')->unique();
            $table->string('event');

            $table->string('url');
            $table->json('payload');
            $table->string('signature')->nullable();

            $table->unsignedInteger('attempts')->default(0);
            $table->unsignedSmallInteger('last_status')->nullable();
            $table->text('last_response')->nullable();
            $table->timestamp('delivered_at')->nullable();
            $table->timestamp('next_attempt_at')->nullable();

            $table->timestamps();

            $table->index(['session_id']);
            $table->index(['delivered_at', 'next_attempt_at']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('webhook_deliveries');
    }
};
