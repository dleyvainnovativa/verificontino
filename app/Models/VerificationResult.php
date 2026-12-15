<?php

namespace App\Models;

use App\Enums\VerificationDecision;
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
            'reason_codes' => 'array',
        ];
    }

    public function session(): BelongsTo
    {
        return $this->belongsTo(VerificationSession::class, 'session_id');
    }
}
