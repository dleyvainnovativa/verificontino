<?php

namespace Database\Seeders;

use App\Enums\MediaType;
use App\Enums\SessionStatus;
use App\Enums\VerificationDecision;
use App\Models\Integrator;
use App\Models\VerificationSession;
use Illuminate\Database\Seeder;
use Illuminate\Support\Str;

/**
 * Populates the dashboard with a realistic spread of sessions. Dev only.
 *
 *   php artisan db:seed --class=Database\\Seeders\\VerificationDemoSeeder
 */
class VerificationDemoSeeder extends Seeder
{
    public function run(): void
    {
        $integrators = Integrator::factory()->count(2)->create();

        // decision => [count, reasons, faceScore, flags]
        $plan = [
            ['status' => SessionStatus::Completed, 'decision' => VerificationDecision::Approved, 'n' => 6,
                'reasons' => [], 'score' => 0.57, 'ocr' => true, 'ine' => true, 'face' => true, 'live' => true],
            ['status' => SessionStatus::Failed, 'decision' => VerificationDecision::Rejected, 'n' => 2,
                'reasons' => ['ine_not_in_nominal_list'], 'score' => 0.55, 'ocr' => true, 'ine' => false, 'face' => true, 'live' => true],
            ['status' => SessionStatus::Failed, 'decision' => VerificationDecision::Rejected, 'n' => 1,
                'reasons' => ['face_no_match'], 'score' => 0.11, 'ocr' => true, 'ine' => true, 'face' => false, 'live' => true],
            ['status' => SessionStatus::Completed, 'decision' => VerificationDecision::Review, 'n' => 2,
                'reasons' => ['face_review'], 'score' => 0.33, 'ocr' => true, 'ine' => true, 'face' => false, 'live' => true],
        ];

        foreach ($plan as $group) {
            for ($i = 0; $i < $group['n']; $i++) {
                $session = VerificationSession::factory()
                    ->for($integrators->random())
                    ->status($group['status'])
                    ->create(['completed_at' => now()->subMinutes(random_int(5, 5000))]);

                $this->attachMedia($session);

                $session->result()->create([
                    'decision' => $group['decision']->value,
                    'ocr_ok' => $group['ocr'],
                    'verificamex_valid' => $group['ine'],
                    'verificamex_result' => ['status' => $group['ine'] ? 'in_nominal_list' : 'not_in_nominal_list'],
                    'face_score' => $group['score'],
                    'face_matched' => $group['face'],
                    'liveness_ok' => $group['live'],
                    'reason_codes' => $group['reasons'],
                ]);

                $session->webhookDeliveries()->create([
                    'event_id' => (string) Str::uuid(),
                    'event' => $group['decision']->webhookEvent(),
                    'url' => $session->effectiveWebhookUrl() ?? 'https://example.test/hook',
                    'payload' => ['event' => $group['decision']->webhookEvent()],
                    'attempts' => 1,
                    'last_status' => 200,
                    'delivered_at' => now(),
                ]);
            }
        }

        // Pending / expired sessions (no result yet).
        VerificationSession::factory()->count(2)->for($integrators->random())->status(SessionStatus::Processing)->create();
        VerificationSession::factory()->count(2)->for($integrators->random())->status(SessionStatus::Created)->create();
        VerificationSession::factory()->count(1)->for($integrators->random())->status(SessionStatus::Expired)->create();
    }

    private function attachMedia(VerificationSession $session): void
    {
        foreach (MediaType::required() as $type) {
            $session->media()->create([
                'type' => $type->value,
                'disk' => 'local',
                'path' => "sessions/{$session->id}/{$type->value}",
                'mime' => $type === MediaType::LivenessVideo ? 'video/webm' : 'image/jpeg',
                'size' => random_int(80_000, 2_000_000),
                'sha256' => hash('sha256', Str::random(16)),
            ]);
        }
    }
}
