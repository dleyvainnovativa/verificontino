<?php

namespace App\Enums;

/**
 * The outcome of the verification pipeline. `Review` lets borderline
 * cases be routed to a human instead of being auto-rejected.
 */
enum VerificationDecision: string
{
    case Approved = 'approved';
    case Rejected = 'rejected';
    case Review = 'review';

    /** Maps the decision to the webhook event name the integrator receives. */
    public function webhookEvent(): string
    {
        return match ($this) {
            self::Approved => 'verification.completed',
            self::Rejected => 'verification.failed',
            self::Review => 'verification.review',
        };
    }

    public function isApproved(): bool
    {
        return $this === self::Approved;
    }
}
