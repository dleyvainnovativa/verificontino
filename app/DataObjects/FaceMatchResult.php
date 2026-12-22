<?php

namespace App\DataObjects;

/**
 * Result of the biometric 1:1 match between the selfie and the INE photo.
 * Performed in-house by our face-match sidecar (YuNet + SFace) — Verificamex
 * does NOT do this step. `score` is the raw SFace cosine similarity.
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
            'percent' => $this->percent(),
        ];
    }

    /**
     * A human-friendly "similitud" percentage (0–100) for this result.
     * This is a presentation value, not a calibrated probability.
     */
    public function percent(): int
    {
        return self::scoreToPercent($this->score, $this->threshold);
    }

    /**
     * Map a raw SFace cosine similarity to an intuitive 0–100 scale, anchored
     * so the configured pass threshold reads as 60%: everything at or above the
     * threshold (a "match") lands in 60–100%, everything below in 0–60%. This
     * keeps the number readable for operators without pretending to be a
     * probability. Raw cosine stays in the DB for audit; this is display only.
     *
     * Examples at threshold 0.363: 0.12 → 20%, 0.33 → 55%, 0.363 → 60%,
     * 0.55 → 72%, 1.0 → 100%.
     */
    public static function scoreToPercent(float $score, float $threshold): int
    {
        $score = max(0.0, min(1.0, $score));
        $threshold = max(0.0001, min(0.9999, $threshold));

        $pct = $score < $threshold
            ? ($score / $threshold) * 60.0
            : 60.0 + (($score - $threshold) / (1.0 - $threshold)) * 40.0;

        return (int) round(max(0.0, min(100.0, $pct)));
    }
}
