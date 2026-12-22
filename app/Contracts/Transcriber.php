<?php

namespace App\Contracts;

use App\DataObjects\TranscriptionResult;

/**
 * Transcribes the audio of the liveness recording so the spoken phrase can be
 * validated server-side. Implementations wrap a managed service (AWS
 * Transcribe) or a self-hosted model (faster-whisper sidecar).
 */
interface Transcriber
{
    /**
     * @param string $mediaPath local path to the audio or video file
     * @param string $languageCode BCP-47 / service language code (e.g. es-MX)
     */
    public function transcribe(string $mediaPath, string $languageCode = 'es-MX'): TranscriptionResult;
}
