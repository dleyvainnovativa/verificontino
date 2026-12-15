<?php

namespace Database\Factories;

use App\Models\Integrator;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Str;

/**
 * @extends Factory<Integrator>
 */
class IntegratorFactory extends Factory
{
    protected $model = Integrator::class;

    public function definition(): array
    {
        $key = 'vg_live_'.Str::random(40);

        return [
            'name' => $this->faker->company(),
            'api_key_hash' => Integrator::hashApiKey($key),
            'api_key_prefix' => substr($key, 0, 12),
            'webhook_url' => 'https://'.$this->faker->domainName().'/webhooks/verify',
            'webhook_secret' => 'whsec_'.Str::random(40),
            'status' => 'active',
        ];
    }

    public function disabled(): static
    {
        return $this->state(fn () => ['status' => 'disabled']);
    }
}
