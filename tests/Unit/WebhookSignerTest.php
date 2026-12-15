<?php

namespace Tests\Unit;

use App\Services\WebhookSigner;
use PHPUnit\Framework\TestCase;

class WebhookSignerTest extends TestCase
{
    public function test_signs_and_verifies_a_payload(): void
    {
        $signer = new WebhookSigner();
        $body = '{"event":"verification.completed","session_id":"abc"}';
        $secret = 'whsec_test';

        $signature = $signer->sign($body, $secret);

        $this->assertStringStartsWith('sha256=', $signature);
        $this->assertTrue($signer->verify($body, $secret, $signature));
    }

    public function test_rejects_a_tampered_body_or_wrong_secret(): void
    {
        $signer = new WebhookSigner();
        $signature = $signer->sign('{"a":1}', 'secret');

        $this->assertFalse($signer->verify('{"a":2}', 'secret', $signature));
        $this->assertFalse($signer->verify('{"a":1}', 'other', $signature));
    }
}
