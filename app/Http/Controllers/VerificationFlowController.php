<?php

namespace App\Http\Controllers;

use App\Enums\MediaType;
use App\Jobs\ProcessVerification;
use App\Models\VerificationSession;
use App\Services\SessionService;
use App\Services\Transcription\PhraseChallenge;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

/**
 * The user-facing hosted flow and the endpoints its capture UI calls.
 * Bound by session UUID; no integrator auth here — the unguessable session
 * URL is the capability.
 */
class VerificationFlowController extends Controller
{
    public function __construct(
        private readonly SessionService $sessions,
        private readonly PhraseChallenge $phrases,
    ) {}

    /** Render the flow. */
    public function show(VerificationSession $session): View|RedirectResponse
    {
        if ($session->isExpired()) {
            $this->sessions->cancel($session); // no-op if already terminal
        }

        if ($session->status->isTerminal()) {
            return redirect()->away($this->returnUrl($session));
        }

        $this->sessions->markInProgress($session);
        $this->ensurePhrase($session);

        return view('verification.flow', ['session' => $session]);
    }

    /** Assign a random spoken-phrase challenge once, stored in metadata. */
    private function ensurePhrase(VerificationSession $session): void
    {
        if (! config('verification.transcription.randomize_phrase', true)) {
            return;
        }

        $meta = $session->metadata ?? [];
        if (! empty($meta['liveness']['phrase']['code'])) {
            return; // already assigned — keep it stable across reloads
        }

        $meta['liveness'] = array_merge($meta['liveness'] ?? [], [
            'phrase' => $this->phrases->generate(),
        ]);
        $session->metadata = $meta;
        $session->save();
    }

    /** Receive one captured artifact (selfie, INE side, or liveness video). */
    public function storeMedia(Request $request, VerificationSession $session): JsonResponse
    {
        abort_unless($session->status->isOpenForCapture(), 409, 'Session is not open for capture.');

        $request->validate([
            'type' => ['required', Rule::in(array_column(MediaType::cases(), 'value'))],
        ]);

        $file = $request->file('file');

        // The whole POST was dropped — almost always post_max_size exceeded.
        if ($file === null) {
            Log::warning('media upload: no file in request', [
                'session' => $session->id,
                'content_length' => $request->header('Content-Length'),
                'post_max_size' => ini_get('post_max_size'),
            ]);

            return response()->json([
                'ok' => false,
                'error' => 'no_file',
                'hint' => 'No file received — the request likely exceeded post_max_size.',
                'post_max_size' => ini_get('post_max_size'),
                'upload_max_filesize' => ini_get('upload_max_filesize'),
            ], 422);
        }

        // PHP marked the upload as failed — surface the real reason + limits.
        if (! $file->isValid()) {
            $reasons = [
                UPLOAD_ERR_INI_SIZE => 'exceeds upload_max_filesize',
                UPLOAD_ERR_FORM_SIZE => 'exceeds the form MAX_FILE_SIZE',
                UPLOAD_ERR_PARTIAL => 'file only partially uploaded',
                UPLOAD_ERR_NO_FILE => 'no file was uploaded',
                UPLOAD_ERR_NO_TMP_DIR => 'missing temporary folder (upload_tmp_dir)',
                UPLOAD_ERR_CANT_WRITE => 'cannot write to disk',
                UPLOAD_ERR_EXTENSION => 'blocked by a PHP extension',
            ];
            $code = $file->getError();

            Log::warning('media upload failed', [
                'session' => $session->id,
                'code' => $code,
                'reason' => $reasons[$code] ?? 'unknown',
                'client_name' => $file->getClientOriginalName(),
                'upload_max_filesize' => ini_get('upload_max_filesize'),
                'post_max_size' => ini_get('post_max_size'),
            ]);

            return response()->json([
                'ok' => false,
                'error' => 'upload_failed',
                'code' => $code,
                'reason' => $reasons[$code] ?? 'unknown',
                'upload_max_filesize' => ini_get('upload_max_filesize'),
                'post_max_size' => ini_get('post_max_size'),
            ], 422);
        }

        // Only now apply the app-level size cap (50 MB).
        $request->validate(['file' => ['file', 'max:51200']]);

        $disk = config('verification.media.disk', 's3');
        $path = $file->store("sessions/{$session->id}", $disk);

        if ($path === false) {
            Log::error('media store failed', [
                'session' => $session->id,
                'disk' => $disk,
            ]);

            return response()->json(['ok' => false, 'error' => 'storage_failed'], 500);
        }

        $type = (string) $request->input('type');
        $session->media()->updateOrCreate(
            ['type' => $type],
            [
                'disk' => $disk,
                'path' => $path,
                'mime' => $file->getClientMimeType(),
                'size' => $file->getSize(),
                'sha256' => hash_file('sha256', $file->getRealPath()),
            ],
        );

        return response()->json(['ok' => true, 'type' => $type]);
    }

    /** Finish capture: record liveness result and queue the pipeline. */
    public function complete(Request $request, VerificationSession $session): JsonResponse
    {
        abort_unless($session->status->isOpenForCapture(), 409, 'Session is not open for capture.');

        if (! $session->hasAllRequiredMedia()) {
            return response()->json(['ok' => false, 'error' => 'missing_media'], 422);
        }

        $validated = $request->validate([
            'liveness' => ['nullable', 'array'],
            'liveness.passed' => ['nullable', 'boolean'],
            'liveness.challenges' => ['nullable', 'array'],
        ]);

        if (isset($validated['liveness'])) {
            // Merge INTO the existing liveness data so the assigned phrase
            // challenge (stored on show) is preserved, not overwritten.
            $meta = $session->metadata ?? [];
            $meta['liveness'] = array_merge($meta['liveness'] ?? [], $validated['liveness']);
            $session->metadata = $meta;
            $session->save();
        }

        ProcessVerification::dispatch($session->id);

        return response()->json([
            'ok' => true,
            'status' => 'processing',
            'poll_url' => route('verification.status', $session),
        ]);
    }

    /** Polled by the processing screen until a decision is written. */
    public function status(VerificationSession $session): JsonResponse
    {
        $done = $session->status->isTerminal();

        return response()->json([
            'status' => $session->status->value,
            'done' => $done,
            'redirect_url' => $done ? $this->returnUrl($session) : null,
        ]);
    }

    private function returnUrl(VerificationSession $session): string
    {
        $separator = str_contains($session->return_url, '?') ? '&' : '?';

        return $session->return_url . $separator . http_build_query([
            'session_id' => $session->id,
            'status' => $session->status->value,
        ]);
    }
}
