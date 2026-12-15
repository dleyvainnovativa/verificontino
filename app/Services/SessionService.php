<?php

namespace App\Services;

use App\Enums\SessionStatus;
use App\Models\Integrator;
use App\Models\VerificationSession;

/**
 * Creates and transitions verification sessions. The create-session API and
 * the hosted flow both go through here so lifecycle rules live in one place.
 */
class SessionService
{
    /**
     * @param array{reference?: ?string, return_url: string, webhook_url?: ?string, metadata?: ?array} $data
     */
    public function create(Integrator $integrator, array $data): VerificationSession
    {
        $ttl = (int) config('verification.session.ttl_minutes', 60);

        return $integrator->sessions()->create([
            'reference' => $data['reference'] ?? null,
            'status' => SessionStatus::Created,
            'return_url' => $data['return_url'],
            'webhook_url' => $data['webhook_url'] ?? null,
            'metadata' => $data['metadata'] ?? null,
            'expires_at' => now()->addMinutes($ttl),
        ]);
    }

    public function markInProgress(VerificationSession $session): void
    {
        if ($session->status === SessionStatus::Created) {
            $session->markStatus(SessionStatus::InProgress);
        }
    }

    public function cancel(VerificationSession $session): void
    {
        if (! $session->status->isTerminal()) {
            $session->markStatus(SessionStatus::Cancelled);
        }
    }

    /** Sweep expired-but-open sessions. Call from a scheduled command. */
    public function expireStale(): int
    {
        return VerificationSession::query()
            ->whereIn('status', [SessionStatus::Created->value, SessionStatus::InProgress->value])
            ->where('expires_at', '<', now())
            ->update(['status' => SessionStatus::Expired->value]);
    }
}
