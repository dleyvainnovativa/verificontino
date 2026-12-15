<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('session_media', function (Blueprint $table) {
            $table->id();

            $table->foreignUuid('session_id')
                ->constrained('verification_sessions')
                ->cascadeOnDelete();

            // selfie | ine_front | ine_back | liveness_video
            $table->string('type');

            // Encrypted object storage reference — never the bytes.
            $table->string('disk')->default('s3');
            $table->string('path');

            $table->string('mime')->nullable();
            $table->unsignedBigInteger('size')->nullable();
            $table->string('sha256', 64)->nullable();

            $table->timestamps();

            $table->unique(['session_id', 'type']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('session_media');
    }
};
