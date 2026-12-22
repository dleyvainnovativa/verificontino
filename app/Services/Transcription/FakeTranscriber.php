<?php

namespace App\Services\Transcription;

use App\Contracts\Transcriber;
use App\DataObjects\TranscriptionResult;

/**
 * Deterministic transcriber for building and testing without a real ASR
 * backend. Returns whatever canned text it's seeded with (default: empty, i.e.
 * "nothing heard"). Tests seed it with the expected phrase to exercise a match.
 */
class FakeTranscriber implements Transcriber
{
    public function __construct(
        private readonly string $text = '',
        private readonly ?float $confidence = 0.99,
    ) {
    }

    public function transcribe(string $mediaPath, string $languageCode = 'es-MX'): TranscriptionResult
    {
        if ($this->text === '') {
            return TranscriptionResult::empty();
        }

        return new TranscriptionResult(
            text: $this->text,
            confidence: $this->confidence,
            raw: ['_fake' => true],
        );
    }
}
