<?php

namespace App\Models;

use App\DataObjects\FaceMatchResult;
use App\Enums\VerificationDecision;
use Illuminate\Database\Eloquent\Casts\Attribute;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class VerificationResult extends Model
{
    protected $fillable = [
        'session_id',
        'decision',
        'ocr_ok',
        'verificamex_valid',
        'verificamex_result',
        'face_score',
        'face_matched',
        'liveness_ok',
        'qr_present',
        'qr_result',
        'phrase_ok',
        'transcript',
        'reason_codes',
    ];

    protected function casts(): array
    {
        return [
            'decision' => VerificationDecision::class,
            'ocr_ok' => 'boolean',
            'verificamex_valid' => 'boolean',
            'verificamex_result' => 'array',
            'face_score' => 'float',
            'face_matched' => 'boolean',
            'liveness_ok' => 'boolean',
            'qr_present' => 'boolean',
            'qr_result' => 'array',
            'phrase_ok' => 'boolean',
            'transcript' => 'array',
            'reason_codes' => 'array',
        ];
    }

    public function session(): BelongsTo
    {
        return $this->belongsTo(VerificationSession::class, 'session_id');
    }

    /**
     * Display-only face similarity as a 0–100 percentage, derived from the raw
     * cosine `face_score` against the configured threshold. Null when no score
     * was recorded (e.g. no face detected or media missing).
     */
    protected function facePercent(): Attribute
    {
        return Attribute::make(
            get: fn (): ?int => $this->face_score === null
                ? null
                : FaceMatchResult::scoreToPercent(
                    (float) $this->face_score,
                    (float) config('verification.face_match.threshold', 0.363),
                ),
        );
    }
}
