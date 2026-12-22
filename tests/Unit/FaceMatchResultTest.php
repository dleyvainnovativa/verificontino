<?php

namespace Tests\Unit;

use App\DataObjects\FaceMatchResult;
use PHPUnit\Framework\TestCase;

class FaceMatchResultTest extends TestCase
{
    public function test_score_maps_to_percent_anchored_on_the_threshold(): void
    {
        $t = 0.363;

        // The threshold itself is the 60% pass line.
        $this->assertSame(60, FaceMatchResult::scoreToPercent($t, $t));

        // Clear non-match sits well below the pass line.
        $this->assertSame(20, FaceMatchResult::scoreToPercent(0.12, $t));

        // Borderline (review) sits just under it.
        $this->assertSame(55, FaceMatchResult::scoreToPercent(0.33, $t));

        // Clear match reads comfortably above the pass line.
        $this->assertSame(72, FaceMatchResult::scoreToPercent(0.55, $t));

        // A perfect cosine is 100%.
        $this->assertSame(100, FaceMatchResult::scoreToPercent(1.0, $t));
    }

    public function test_percent_is_clamped_and_handles_out_of_range_scores(): void
    {
        $t = 0.363;

        // Negative cosine (opposite faces) floors at 0%.
        $this->assertSame(0, FaceMatchResult::scoreToPercent(-0.2, $t));

        // Above 1.0 (shouldn't happen) caps at 100%.
        $this->assertSame(100, FaceMatchResult::scoreToPercent(1.5, $t));
    }

    public function test_percent_method_matches_the_static_mapping(): void
    {
        $result = new FaceMatchResult(matched: true, score: 0.55, threshold: 0.363);

        $this->assertSame(
            FaceMatchResult::scoreToPercent(0.55, 0.363),
            $result->percent(),
        );
        $this->assertSame(72, $result->toArray()['percent']);
    }
}
