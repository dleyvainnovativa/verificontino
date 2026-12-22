<?php

namespace App\Jobs;

use App\Models\VerificationSession;
use App\Models\WebhookDelivery;
use App\Services\WebhookSigner;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Str;
use RuntimeException;

/**
 * Delivers a signed webhook to the integrator, at-least-once, with
 * exponential backoff. The delivery row keeps a stable event_id across
 * retries so the integrator can dedupe.
 */
class DeliverWebhook implements ShouldQueue
{
    use Queueable;

    public int $tries = 8;

    public function __construct(
        public readonly string $sessionId,
        public readonly string $event,
    ) {
    }

    /** Backoff schedule in seconds between retries. */
    public function backoff(): array
    {
        return [10, 30, 60, 300, 900, 1800, 3600];
    }

    public function handle(WebhookSigner $signer): void
    {
        $session = VerificationSession::with(['integrator', 'result'])->find($this->sessionId);

        if ($session === null) {
            return;
        }

        $url = $session->effectiveWebhookUrl();
        if (empty($url)) {
            return; // Integrator opted out of webhooks; redirect still happens.
        }

        // One delivery record per (session, event), stable id across retries.
        $delivery = WebhookDelivery::firstOrCreate(
            ['session_id' => $session->id, 'event' => $this->event],
            ['event_id' => (string) Str::uuid(), 'url' => $url, 'payload' => []],
        );

        $payload = $this->buildPayload($session, $delivery->event_id);
        $rawBody = json_encode($payload, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE);
        $secret = (string) $session->integrator->webhook_secret;
        $signature = $signer->sign($rawBody, $secret);

        $delivery->forceFill([
            'url' => $url,
            'payload' => $payload,
            'signature' => $signature,
            'attempts' => $delivery->attempts + 1,
            'next_attempt_at' => null,
        ])->save();

        $response = Http::timeout(15)
            ->withBody($rawBody, 'application/json')
            ->withHeaders([
                WebhookSigner::HEADER => $signature,
                'X-Gateway-Event' => $this->event,
                'X-Gateway-Event-Id' => $delivery->event_id,
            ])
            ->post($url);

        $delivery->forceFill([
            'last_status' => $response->status(),
            'last_response' => Str::limit($response->body(), 2000),
        ])->save();

        if ($response->successful()) {
            $delivery->forceFill(['delivered_at' => now()])->save();

            return;
        }

        // Non-2xx → throw so the queue retries with backoff.
        throw new RuntimeException(
            "Webhook delivery for session {$session->id} failed with HTTP {$response->status()}"
        );
    }

    /** @return array<string, mixed> */
    private function buildPayload(VerificationSession $session, string $eventId): array
    {
        $result = $session->result;

        return [
            'event' => $this->event,
            'event_id' => $eventId,
            'session_id' => $session->id,
            'reference' => $session->reference,
            'status' => $session->status->value,
            'decision' => $result ? [
                'decision' => $result->decision->value,
                'ocr_ok' => $result->ocr_ok,
                'ine_valid' => $result->verificamex_valid,
                'face_matched' => $result->face_matched,
                'face_score' => $result->face_score,
                'face_percent' => $result->face_percent,
                'liveness_ok' => $result->liveness_ok,
                'qr_present' => $result->qr_present,
                'qr' => $result->qr_result,
                'phrase_ok' => $result->phrase_ok,
                'reason_codes' => $result->reason_codes ?? [],
            ] : null,
            'created_at' => now()->toIso8601String(),
        ];
    }
}
