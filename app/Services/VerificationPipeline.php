<?php

namespace App\Services;

use App\Contracts\FaceMatcher;
use App\Contracts\OcrEngine;
use App\Contracts\VerificamexClient;
use App\DataObjects\FaceMatchResult;
use App\DataObjects\IneValidationResult;
use App\Enums\MediaType;
use App\Enums\SessionStatus;
use App\Enums\VerificationDecision;
use App\Jobs\DeliverWebhook;
use App\Models\SessionMedia;
use App\Models\VerificationSession;
use Illuminate\Support\Facades\Storage;

/**
 * Runs the server-side checks for a session in order and writes a decision:
 * OCR → Verificamex registry validation → face match → liveness → decision.
 * Invoked from the ProcessVerification queued job.
 */
class VerificationPipeline
{
    public function __construct(
        private readonly OcrEngine $ocr,
        private readonly VerificamexClient $verificamex,
        private readonly FaceMatcher $faceMatcher,
    ) {
    }

    public function run(VerificationSession $session): void
    {
        $session->markStatus(SessionStatus::Processing);

        // Guard: every required artifact must be present.
        if (! $session->hasAllRequiredMedia()) {
            $this->finish($session, VerificationDecision::Rejected, [
                'ocr_ok' => false,
                'verificamex_valid' => false,
                'verificamex_result' => null,
                'face_score' => null,
                'face_matched' => false,
                'liveness_ok' => false,
                'reason_codes' => ['missing_media'],
            ]);

            return;
        }

        $temp = [];

        try {
            $frontPath = $this->localPath($this->media($session, MediaType::IneFront), $temp);
            $backPath = $this->localPath($this->media($session, MediaType::IneBack), $temp);
            $selfiePath = $this->localPath($this->media($session, MediaType::Selfie), $temp);

            // 1. OCR (ours) — extract the INE fields.
            $fields = $this->ocr->extract($frontPath, $backPath);
            $session->ineData()->updateOrCreate(
                ['session_id' => $session->id],
                ['fields' => $fields->toArray()],
            );
            $ocrOk = $fields->hasMinimumForValidation();

            // 2. Verificamex registry validation.
            $ineResult = $ocrOk
                ? $this->verificamex->validateIne($fields)
                : new IneValidationResult(valid: false, status: 'ocr_unreadable');

            // 3. Biometric 1:1 face match (ours — not Verificamex).
            $face = $this->faceMatcher->match($selfiePath, $frontPath);

            // 4. Liveness evaluation (challenges recorded client-side).
            $livenessOk = $this->livenessPassed($session);

            // 5. Decision.
            [$decision, $reasons] = $this->decide($ocrOk, $ineResult, $face, $livenessOk);

            $this->finish($session, $decision, [
                'ocr_ok' => $ocrOk,
                'verificamex_valid' => $ineResult->valid,
                'verificamex_result' => $ineResult->toArray(),
                'face_score' => $face->score,
                'face_matched' => $face->matched,
                'liveness_ok' => $livenessOk,
                'reason_codes' => $reasons,
            ]);
        } finally {
            foreach ($temp as $path) {
                @unlink($path);
            }
        }
    }

    /**
     * @return array{0: VerificationDecision, 1: array<int, string>}
     */
    private function decide(
        bool $ocrOk,
        IneValidationResult $ine,
        FaceMatchResult $face,
        bool $livenessOk,
    ): array {
        if (! $ocrOk) {
            return [VerificationDecision::Rejected, ['ocr_unreadable']];
        }

        if (! $ine->valid) {
            return [VerificationDecision::Rejected, ['ine_'.$ine->status]];
        }

        if (! $livenessOk) {
            return [VerificationDecision::Rejected, ['liveness_failed']];
        }

        if ($face->matched) {
            return [VerificationDecision::Approved, []];
        }

        // Borderline face score routes to manual review instead of auto-reject.
        $band = (float) config('verification.face_match.review_band', 0.10);
        if ($face->score >= ($face->threshold - $band)) {
            return [VerificationDecision::Review, ['face_review']];
        }

        return [VerificationDecision::Rejected, ['face_no_match']];
    }

    /** @param array<string, mixed> $attributes */
    private function finish(VerificationSession $session, VerificationDecision $decision, array $attributes): void
    {
        $session->result()->updateOrCreate(
            ['session_id' => $session->id],
            array_merge($attributes, ['decision' => $decision->value]),
        );

        $session->markStatus(
            $decision === VerificationDecision::Rejected
                ? SessionStatus::Failed
                : SessionStatus::Completed,
        );

        DeliverWebhook::dispatch($session->id, $decision->webhookEvent());
    }

    /**
     * Liveness verdict. The hosted flow records which challenges were detected
     * client-side into the session metadata; the server trusts the recorded
     * result plus the presence of the liveness video as proof.
     */
    private function livenessPassed(VerificationSession $session): bool
    {
        $liveness = $session->metadata['liveness'] ?? null;

        // No recorded challenge data yet → pass if the video exists. Tighten
        // once the capture UI writes per-challenge results.
        if (! is_array($liveness)) {
            return $session->media()->where('type', MediaType::LivenessVideo->value)->exists();
        }

        return (bool) ($liveness['passed'] ?? false);
    }

    private function media(VerificationSession $session, MediaType $type): ?SessionMedia
    {
        return $session->media->firstWhere('type', $type);
    }

    /**
     * Return a locally readable path for a media item, downloading from
     * object storage to a temp file when the disk isn't local.
     *
     * @param array<int, string> $temp collects temp paths for cleanup
     */
    private function localPath(?SessionMedia $media, array &$temp): string
    {
        if ($media === null) {
            return '';
        }

        $disk = Storage::disk($media->disk);

        // Local disks can hand back a real filesystem path.
        if (method_exists($disk, 'path') && $media->disk === 'local') {
            return $disk->path($media->path);
        }

        $tmp = tempnam(sys_get_temp_dir(), 'vg_');
        file_put_contents($tmp, $disk->get($media->path));
        $temp[] = $tmp;

        return $tmp;
    }
}
