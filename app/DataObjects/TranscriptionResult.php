<?php

namespace App\DataObjects;

/**
 * Result of transcribing the liveness audio. `text` is the recognized speech;
 * `confidence` is 0–1 when the backend reports it, else null.
 */
final readonly class TranscriptionResult
{
    public function __construct(
        public ?string $text = null,
        public ?float $confidence = null,
        /** @var array<string, mixed> Raw backend response, for audit. */
        public array $raw = [],
    ) {
    }

    public static function empty(): self
    {
        return new self();
    }

    public function isEmpty(): bool
    {
        return $this->text === null || trim($this->text) === '';
    }

    /** @return array<string, mixed> */
    public function toArray(): array
    {
        return [
            'text' => $this->text,
            'confidence' => $this->confidence,
        ];
    }
}
