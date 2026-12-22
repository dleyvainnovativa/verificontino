<?php

namespace Tests\Feature;

use App\Enums\MediaType;
use App\Enums\SessionStatus;
use App\Enums\VerificationDecision;
use App\Jobs\DeliverWebhook;
use App\Models\VerificationSession;
use App\Services\FaceMatch\FakeFaceMatcher;
use App\Services\Ocr\FakeOcrEngine;
use App\Services\Qr\FakeQrReader;
use App\Services\Qr\IneQrParser;
use App\Services\Transcription\FakeTranscriber;
use App\Services\Transcription\PhraseChallenge;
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

    private function pipeline(
        string $ine = 'approve',
        string $face = 'approve',
        bool $unreadable = false,
        string $qr = 'present',
        string $transcript = '',
    ): VerificationPipeline {
        return new VerificationPipeline(
            new FakeOcrEngine($unreadable),
            new FakeVerificamexClient($ine),
            new FakeFaceMatcher($face, 0.363),
            new FakeQrReader(new IneQrParser(), $qr),
            new FakeTranscriber($transcript),
            new PhraseChallenge(),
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

    public function test_records_ine_qr_authenticity(): void
    {
        Queue::fake();
        $session = $this->sessionWithMedia();

        $this->pipeline()->run($session);

        $session->refresh();
        $this->assertTrue($session->result->qr_present);
        $this->assertTrue($session->result->qr_result['is_ine_qr']);
    }

    public function test_absent_qr_does_not_change_the_decision_by_default(): void
    {
        Queue::fake();
        $session = $this->sessionWithMedia();

        $this->pipeline(qr: 'absent')->run($session);

        $session->refresh();
        // QR is informational unless verification.qr.require is enabled.
        $this->assertSame(VerificationDecision::Approved->value, $session->result->decision->value);
        $this->assertFalse($session->result->qr_present);
    }

    public function test_validates_the_spoken_phrase_when_assigned(): void
    {
        Queue::fake();
        $session = $this->sessionWithMedia();
        $session->metadata = ['liveness' => ['phrase' => [
            'code' => '1234',
            'text' => 'Confirmo mi identidad con el código 1 2 3 4',
        ]]];
        $session->save();

        $this->pipeline(transcript: 'confirmo mi identidad con el código 1 2 3 4')->run($session);

        $session->refresh();
        $this->assertTrue($session->result->phrase_ok);
        $this->assertSame(VerificationDecision::Approved->value, $session->result->decision->value);
    }

    public function test_phrase_mismatch_is_recorded_but_not_gated_by_default(): void
    {
        Queue::fake();
        $session = $this->sessionWithMedia();
        $session->metadata = ['liveness' => ['phrase' => ['code' => '1234', 'text' => 'código 1 2 3 4']]];
        $session->save();

        $this->pipeline(transcript: 'algo completamente distinto')->run($session);

        $session->refresh();
        $this->assertFalse($session->result->phrase_ok);
        $this->assertSame(VerificationDecision::Approved->value, $session->result->decision->value);
    }
}
