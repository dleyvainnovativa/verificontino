<?php

namespace App\Console\Commands;

use App\Services\SessionService;
use Illuminate\Console\Command;

/**
 * Expire sessions that were never completed in time. Schedule this every
 * few minutes in routes/console.php.
 */
class ExpireSessions extends Command
{
    protected $signature = 'gateway:expire-sessions';

    protected $description = 'Mark created/in-progress sessions past their expiry as expired';

    public function handle(SessionService $sessions): int
    {
        $count = $sessions->expireStale();

        $this->info("Expired {$count} session(s).");

        return self::SUCCESS;
    }
}
