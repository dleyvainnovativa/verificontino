<?php

namespace Database\Factories;

use App\Enums\SessionStatus;
use App\Models\Integrator;
use App\Models\VerificationSession;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<VerificationSession>
 */
class VerificationSessionFactory extends Factory
{
    protected $model = VerificationSession::class;

    public function definition(): array
    {
        return [
            'integrator_id' => Integrator::factory(),
            'reference' => 'order_'.$this->faker->numberBetween(1000, 9999),
            'status' => SessionStatus::Created,
            'return_url' => 'https://'.$this->faker->domainName().'/done',
            'webhook_url' => null,
            'metadata' => null,
            'expires_at' => now()->addHour(),
        ];
    }

    public function status(SessionStatus $status): static
    {
        return $this->state(fn () => ['status' => $status]);
    }
}
