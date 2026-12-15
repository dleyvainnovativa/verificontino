<?php

namespace Tests\Feature;

use App\Models\Integrator;
use App\Models\VerificationSession;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class SessionApiTest extends TestCase
{
    use RefreshDatabase;

    public function test_requires_an_api_key(): void
    {
        $this->postJson('/api/v1/sessions', ['return_url' => 'https://acme.test/done'])
            ->assertStatus(401);
    }

    public function test_creates_a_session_with_a_valid_key(): void
    {
        ['api_key' => $key] = Integrator::provision('Acme');

        $this->withToken($key)
            ->postJson('/api/v1/sessions', [
                'reference' => 'order_1',
                'return_url' => 'https://acme.test/done',
            ])
            ->assertCreated()
            ->assertJsonStructure(['session_id', 'status', 'verification_url', 'expires_at']);
    }

    public function test_validates_the_return_url(): void
    {
        ['api_key' => $key] = Integrator::provision('Acme');

        $this->withToken($key)
            ->postJson('/api/v1/sessions', ['return_url' => 'not-a-url'])
            ->assertStatus(422);
    }

    public function test_fetches_and_cancels_a_session(): void
    {
        ['integrator' => $integrator, 'api_key' => $key] = Integrator::provision('Acme');
        $session = VerificationSession::factory()->for($integrator)->create();

        $this->withToken($key)
            ->getJson("/api/v1/sessions/{$session->id}")
            ->assertOk()
            ->assertJsonPath('session_id', $session->id);

        $this->withToken($key)
            ->postJson("/api/v1/sessions/{$session->id}/cancel")
            ->assertOk()
            ->assertJsonPath('status', 'cancelled');
    }

    public function test_cannot_read_another_integrators_session(): void
    {
        ['api_key' => $keyA] = Integrator::provision('A');
        ['integrator' => $intB] = Integrator::provision('B');
        $session = VerificationSession::factory()->for($intB)->create();

        $this->withToken($keyA)
            ->getJson("/api/v1/sessions/{$session->id}")
            ->assertNotFound();
    }
}
