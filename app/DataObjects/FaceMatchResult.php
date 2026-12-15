<?php

namespace App\DataObjects;

/**
 * Result of the biometric 1:1 match between the selfie and the INE photo,
 * performed by Verificamex.
 */
final readonly class FaceMatchResult
{
    public function __construct(
        public bool $matched,
        /** Similarity score in [0, 1]. */
        public float $score,
        /** The threshold the score was compared against. */
        public float $threshold,
        /** @var array<string, mixed> Raw provider response for audit. */
        public array $raw = [],
    ) {
    }

    /**
     * @param array<string, mixed> $data
     */
    public static function fromArray(array $data, float $threshold): self
    {
        $score = (float) ($data['score'] ?? 0.0);

        return new self(
            matched: $score >= $threshold,
            score: $score,
            threshold: $threshold,
            raw: $data['raw'] ?? [],
        );
    }

    /** @return array<string, mixed> */
    public function toArray(): array
    {
        return [
            'matched' => $this->matched,
            'score' => $this->score,
            'threshold' => $this->threshold,
            'raw' => $this->raw,
        ];
    }
}
