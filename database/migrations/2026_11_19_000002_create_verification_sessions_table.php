<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('verification_sessions', function (Blueprint $table) {
            // UUID primary key: it appears in the public hosted-flow URL,
            // so it must not be guessable or enumerable.
            $table->uuid('id')->primary();

            $table->foreignId('integrator_id')
                ->constrained('integrators')
                ->cascadeOnDelete();

            // The integrator's own identifier for this verification
            // (order id, user id, etc.), echoed back in the webhook.
            $table->string('reference')->nullable();

            $table->string('status')->default('created');

            // Where the user is sent back after the flow (UX only — the
            // webhook is the source of truth).
            $table->string('return_url');

            // Optional per-session webhook override; falls back to the
            // integrator's default when null.
            $table->string('webhook_url')->nullable();

            $table->json('metadata')->nullable();

            $table->timestamp('expires_at')->nullable();
            $table->timestamp('completed_at')->nullable();
            $table->timestamps();

            $table->index(['integrator_id', 'status']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('verification_sessions');
    }
};
