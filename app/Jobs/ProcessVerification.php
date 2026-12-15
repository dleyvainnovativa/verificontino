<?php

namespace App\Jobs;

use App\Services\VerificationPipeline;
use App\Models\VerificationSession;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;

/**
 * Runs the verification pipeline for a session off the request cycle.
 * Dispatched once the user finishes capture in the hosted flow.
 */
class ProcessVerification implements ShouldQueue
{
    use Queueable;

    public int $tries = 3;

    public function __construct(
        public readonly string $sessionId,
    ) {
    }

    public function handle(VerificationPipeline $pipeline): void
    {
        $session = VerificationSession::with(['integrator', 'media'])->find($this->sessionId);

        if ($session === null) {
            return;
        }

        $pipeline->run($session);
    }
}
