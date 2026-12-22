<?php

namespace App\Services\Transcription;

use App\Contracts\Transcriber;
use App\DataObjects\TranscriptionResult;
use Illuminate\Support\Facades\Http;
use RuntimeException;

/**
 * Calls the self-hosted faster-whisper sidecar (see audio_service/):
 *
 *   POST {base}/transcribe   (multipart: file, lang)
 *   → { "text": "...", "confidence": 0.0-1.0|null, "language": "es" }
 *
 * The sidecar decodes the uploaded media with ffmpeg, so the liveness .webm
 * can be sent as-is. Enable with TRANSCRIBE_DRIVER=whisper.
 */
class WhisperTranscriber implements Transcriber
{
    public function __construct(
        private readonly string $baseUrl,
        private readonly int $timeout = 60,
        private readonly ?string $token = null,
    ) {
        if ($this->baseUrl === '') {
            throw new RuntimeException(
                'Transcription sidecar URL is not set. Set TRANSCRIBE_URL, or use TRANSCRIBE_DRIVER=fake.'
            );
        }
    }

    public function transcribe(string $mediaPath, string $languageCode = 'es-MX'): TranscriptionResult
    {
        $request = Http::baseUrl($this->baseUrl)->timeout($this->timeout)->acceptJson();

        if ($this->token) {
            $request = $request->withToken($this->token);
        }

        $response = $request
            ->attach('file', (string) file_get_contents($mediaPath), 'liveness.webm')
            ->post('/transcribe', ['lang' => $languageCode]);

        if ($response->failed()) {
            throw new RuntimeException(
                "Transcription sidecar failed with HTTP {$response->status()}: ".$response->body()
            );
        }

        $body = $response->json();

        return new TranscriptionResult(
            text: $body['text'] ?? null,
            confidence: isset($body['confidence']) ? (float) $body['confidence'] : null,
            raw: is_array($body) ? $body : [],
        );
    }
}
