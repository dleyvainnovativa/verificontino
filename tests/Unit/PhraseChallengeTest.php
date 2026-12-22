<?php

namespace Tests\Unit;

use App\Services\Transcription\PhraseChallenge;
use PHPUnit\Framework\TestCase;

class PhraseChallengeTest extends TestCase
{
    public function test_generates_a_four_digit_code_inside_the_phrase(): void
    {
        $c = (new PhraseChallenge())->generate();

        $this->assertMatchesRegularExpression('/^\d{4}$/', $c['code']);
        $this->assertStringContainsString(implode(' ', str_split($c['code'])), $c['text']);
    }

    public function test_matches_code_written_as_digits(): void
    {
        $p = new PhraseChallenge();
        $this->assertTrue($p->matches(['code' => '4729'], 'confirmo mi identidad con el código 4729'));
    }

    public function test_matches_code_spoken_as_words(): void
    {
        $p = new PhraseChallenge();
        $this->assertTrue($p->matches(['code' => '4729'], 'cuatro siete dos nueve'));
    }

    public function test_rejects_wrong_empty_or_missing(): void
    {
        $p = new PhraseChallenge();
        $this->assertFalse($p->matches(['code' => '4729'], 'uno dos tres cuatro'));
        $this->assertFalse($p->matches(['code' => '4729'], null));
        $this->assertFalse($p->matches(['code' => ''], 'cuatro siete dos nueve'));
    }
}
