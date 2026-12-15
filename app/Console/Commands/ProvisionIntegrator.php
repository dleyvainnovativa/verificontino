<?php

namespace App\Console\Commands;

use App\Models\Integrator;
use Illuminate\Console\Command;

/**
 * Create an integrator and print its API key once. Handy for local testing.
 *
 *   php artisan gateway:provision-integrator "Acme SA de CV" --webhook=https://acme.test/webhooks/verify
 */
class ProvisionIntegrator extends Command
{
    protected $signature = 'gateway:provision-integrator {name} {--webhook=}';

    protected $description = 'Create an integrator and output its API key (shown once)';

    public function handle(): int
    {
        ['integrator' => $integrator, 'api_key' => $apiKey] = Integrator::provision(
            $this->argument('name'),
            $this->option('webhook') ?: null,
        );

        $this->info("Integrator created: {$integrator->name} (#{$integrator->id})");
        $this->line('API key (store it now, it will not be shown again):');
        $this->line("  {$apiKey}");
        $this->line("Webhook secret is set; retrieve it from the DB to configure your receiver.");

        return self::SUCCESS;
    }
}
