<?php

namespace App\Models;

use App\Enums\MediaType;
use App\Enums\SessionStatus;
use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;

/**
 * The unit of work. One verification attempt by one end user, created by an
 * integrator and driven to a decision through the hosted flow and pipeline.
 */
class VerificationSession extends Model
{
    use HasFactory;
    use HasUuids;

    protected $fillable = [
        'integrator_id',
        'reference',
        'status',
        'return_url',
        'webhook_url',
        'metadata',
        'expires_at',
    ];

    protected function casts(): array
    {
        return [
            'status' => SessionStatus::class,
            'metadata' => 'array',
            'expires_at' => 'datetime',
            'completed_at' => 'datetime',
        ];
    }

    public function integrator(): BelongsTo
    {
        return $this->belongsTo(Integrator::class);
    }

    public function media(): HasMany
    {
        return $this->hasMany(SessionMedia::class, 'session_id');
    }

    public function ineData(): HasOne
    {
        return $this->hasOne(IneData::class, 'session_id');
    }

    public function result(): HasOne
    {
        return $this->hasOne(VerificationResult::class, 'session_id');
    }

    public function webhookDeliveries(): HasMany
    {
        return $this->hasMany(WebhookDelivery::class, 'session_id');
    }

    /** Per-session override, falling back to the integrator's default. */
    public function effectiveWebhookUrl(): ?string
    {
        return $this->webhook_url ?: $this->integrator?->webhook_url;
    }

    public function isExpired(): bool
    {
        return $this->expires_at !== null && $this->expires_at->isPast();
    }

    /** True once every required media item has been captured. */
    public function hasAllRequiredMedia(): bool
    {
        // Eloquent applies the `type` enum cast on pluck, so normalize both
        // enum instances and raw strings to the backing value before comparing.
        $present = $this->media()
            ->pluck('type')
            ->map(fn($type) => $type instanceof MediaType ? $type->value : $type)
            ->all();

        foreach (MediaType::required() as $required) {
            if (! in_array($required->value, $present, true)) {
                return false;
            }
        }

        return true;
    }

    public function markStatus(SessionStatus $status): void
    {
        $this->status = $status;

        if ($status === SessionStatus::Completed || $status === SessionStatus::Failed) {
            $this->completed_at = now();
        }

        $this->save();
    }
}
