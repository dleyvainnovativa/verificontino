<?php

namespace App\Services\FaceMatch;

use App\Contracts\FaceMatcher;
use App\DataObjects\FaceMatchResult;

/**
 * Deterministic face matcher for building and testing without the Python
 * service. Scores are on the SFace cosine scale (same as the real service),
 * so the configured threshold is meaningful in both modes.
 * Drive the score with config('verification.face_match.fake_scenario'):
 *
 *   'approve'     → 0.55 (clear match)
 *   'reject_face' → 0.12 (clear non-match)
 *   'review'      → 0.33 (just under threshold → routes to manual review)
 */
class FakeFaceMatcher implements FaceMatcher
{
    public function __construct(
        private readonly string $scenario = 'approve',
        private readonly float $threshold = 0.363,
    ) {
    }

    public function match(string $selfiePath, string $inePhotoPath): FaceMatchResult
    {
        $score = match ($this->scenario) {
            'reject_face' => 0.12,
            'review' => 0.33,
            default => 0.55,
        };

        return new FaceMatchResult(
            matched: $score >= $this->threshold,
            score: $score,
            threshold: $this->threshold,
            raw: ['_fake' => true, '_scenario' => $this->scenario],
        );
    }
}
