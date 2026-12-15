<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Str;

/**
 * A client application that consumes the gateway. Authenticates to the API
 * with a secret Bearer key and receives signed webhooks.
 */
class Integrator extends Model
{
    use HasFactory;

    protected $fillable = [
        'name',
        'api_key_hash',
        'api_key_prefix',
        'webhook_url',
        'webhook_secret',
        'status',
    ];

    protected $hidden = [
        'api_key_hash',
        'webhook_secret',
    ];

    protected function casts(): array
    {
        return [
            // Encrypted at rest; decrypted transparently when signing.
            'webhook_secret' => 'encrypted',
        ];
    }

    public function sessions(): HasMany
    {
        return $this->hasMany(VerificationSession::class);
    }

    public function isActive(): bool
    {
        return $this->status === 'active';
    }

    /**
     * Fast, lookup-friendly hash of an API key. Not a password — it's a
     * high-entropy token — so a plain SHA-256 keyed lookup is appropriate
     * and avoids a per-row bcrypt comparison.
     */
    public static function hashApiKey(string $plainKey): string
    {
        return hash('sha256', $plainKey);
    }

    /**
     * Create an integrator and return the plaintext API key exactly once.
     * The caller must show it to the user now; it cannot be recovered later.
     *
     * @return array{integrator: self, api_key: string}
     */
    public static function provision(string $name, ?string $webhookUrl = null): array
    {
        $plainKey = 'vg_live_'.Str::random(40);

        $integrator = self::create([
            'name' => $name,
            'api_key_hash' => self::hashApiKey($plainKey),
            'api_key_prefix' => substr($plainKey, 0, 12),
            'webhook_url' => $webhookUrl,
            'webhook_secret' => 'whsec_'.Str::random(40),
            'status' => 'active',
        ]);

        return ['integrator' => $integrator, 'api_key' => $plainKey];
    }
}
