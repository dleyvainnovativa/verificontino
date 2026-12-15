<?php

namespace Tests\Unit;

use App\DataObjects\IneFields;
use App\Services\FaceMatch\FakeFaceMatcher;
use App\Services\Verificamex\FakeVerificamexClient;
use PHPUnit\Framework\TestCase;

class FakeDriversTest extends TestCase
{
    public function test_fake_verificamex_scenarios(): void
    {
        $fields = new IneFields(cic: '123456789', idCitizen: '031206745', model: 'E');

        $this->assertTrue((new FakeVerificamexClient('approve'))->validateIne($fields)->valid);
        $this->assertFalse((new FakeVerificamexClient('reject_ine'))->validateIne($fields)->valid);
    }

    public function test_fake_face_matcher_scenarios(): void
    {
        $threshold = 0.363;

        $approve = (new FakeFaceMatcher('approve', $threshold))->match('s', 'i');
        $this->assertTrue($approve->matched);
        $this->assertGreaterThanOrEqual($threshold, $approve->score);

        $reject = (new FakeFaceMatcher('reject_face', $threshold))->match('s', 'i');
        $this->assertFalse($reject->matched);

        // Review scenario sits just below the threshold.
        $review = (new FakeFaceMatcher('review', $threshold))->match('s', 'i');
        $this->assertFalse($review->matched);
        $this->assertGreaterThanOrEqual($threshold - 0.10, $review->score);
    }
}
