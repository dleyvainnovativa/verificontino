<?php

namespace App\Services;

/**
 * HMAC-SHA256 signing for webhook payloads, Stripe-style. The integrator
 * recomputes the signature over the raw body with their webhook secret and
 * rejects anything that doesn't match.
 */
class WebhookSigner
{
    /** Header name carrying the signature. */
    public const HEADER = 'X-Gateway-Signature';

    /** Signature over the exact bytes that will be sent as the body. */
    public function sign(string $rawBody, string $secret): string
    {
        return 'sha256='.hash_hmac('sha256', $rawBody, $secret);
    }

    /** Constant-time verification, for the integrator side / tests. */
    public function verify(string $rawBody, string $secret, string $signature): bool
    {
        return hash_equals($this->sign($rawBody, $secret), $signature);
    }
}
