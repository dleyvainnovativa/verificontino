<?php

namespace Tests\Feature;

use App\Enums\MediaType;
use App\Enums\SessionStatus;
use App\Enums\VerificationDecision;
use App\Jobs\DeliverWebhook;
use App\Models\VerificationSession;
use App\Services\FaceMatch\FakeFaceMatcher;
use App\Services\Ocr\FakeOcrEngine;
use App\Services\Verificamex\FakeVerificamexClient;
use App\Services\VerificationPipeline;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Queue;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class VerificationPipelineTest extends TestCase
{
    use RefreshDatabase;

    private function sessionWithMedia(): VerificationSession
    {
        Storage::fake('local');
        $session = VerificationSession::factory()->create();

        foreach (MediaType::required() as $type) {
            $session->media()->create([
                'type' => $type->value,
                'disk' => 'local',
                'path' => "sessions/{$session->id}/{$type->value}.jpg",
            ]);
        }

        return $session->load('media');
    }

    private function pipeline(string $ine = 'approve', string $face = 'approve', bool $unreadable = false): VerificationPipeline
    {
        return new VerificationPipeline(
            new FakeOcrEngine($unreadable),
            new FakeVerificamexClient($ine),
            new FakeFaceMatcher($face, 0.363),
        );
    }

    public function test_approves_when_all_checks_pass(): void
    {
        Queue::fake();
        $session = $this->sessionWithMedia();

        $this->pipeline()->run($session);

        $session->refresh();
        $this->assertSame(SessionStatus::Completed, $session->status);
        $this->assertSame(VerificationDecision::Approved->value, $session->result->decision->value);
        Queue::assertPushed(DeliverWebhook::class);
    }

    public function test_rejects_when_ine_not_on_nominal_list(): void
    {
        Queue::fake();
        $session = $this->sessionWithMedia();

        $this->pipeline(ine: 'reject_ine')->run($session);

        $session->refresh();
        $this->assertSame(SessionStatus::Failed, $session->status);
        $this->assertSame(VerificationDecision::Rejected->value, $session->result->decision->value);
        $this->assertContains('ine_not_in_nominal_list', $session->result->reason_codes);
    }

    public function test_rejects_on_face_non_match(): void
    {
        Queue::fake();
        $session = $this->sessionWithMedia();

        $this->pipeline(face: 'reject_face')->run($session);

        $session->refresh();
        $this->assertSame(VerificationDecision::Rejected->value, $session->result->decision->value);
        $this->assertContains('face_no_match', $session->result->reason_codes);
    }

    public function test_routes_borderline_face_to_review(): void
    {
        Queue::fake();
        $session = $this->sessionWithMedia();

        $this->pipeline(face: 'review')->run($session);

        $session->refresh();
        $this->assertSame(VerificationDecision::Review->value, $session->result->decision->value);
        $this->assertSame(SessionStatus::Completed, $session->status);
    }

    public function test_rejects_when_ocr_unreadable(): void
    {
        Queue::fake();
        $session = $this->sessionWithMedia();

        $this->pipeline(unreadable: true)->run($session);

        $session->refresh();
        $this->assertSame(VerificationDecision::Rejected->value, $session->result->decision->value);
        $this->assertContains('ocr_unreadable', $session->result->reason_codes);
    }

    public function test_rejects_when_media_missing(): void
    {
        Queue::fake();
        $session = VerificationSession::factory()->create()->load('media');

        $this->pipeline()->run($session);

        $session->refresh();
        $this->assertSame(SessionStatus::Failed, $session->status);
        $this->assertContains('missing_media', $session->result->reason_codes);
    }
}
