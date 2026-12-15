<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('integrators', function (Blueprint $table) {
            $table->id();
            $table->string('name');

            // API auth. The full key is shown once at creation; we store a
            // fast hash for O(1) lookup and a short prefix for display.
            $table->string('api_key_hash', 64)->unique();
            $table->string('api_key_prefix', 16)->index();

            // Where completed-verification webhooks are delivered by default.
            // A session may override this per request.
            $table->string('webhook_url')->nullable();

            // Secret used to HMAC-sign webhook payloads. Encrypted at rest
            // via the model cast.
            $table->text('webhook_secret')->nullable();

            $table->string('status')->default('active'); // active | disabled
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('integrators');
    }
};
