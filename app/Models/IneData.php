<?php

namespace App\Models;

use App\DataObjects\IneFields;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * The OCR-extracted INE fields for a session. The `fields` column is
 * encrypted at rest because it holds sensitive PII.
 */
class IneData extends Model
{
    protected $table = 'ine_data';

    protected $fillable = [
        'session_id',
        'fields',
    ];

    protected function casts(): array
    {
        return [
            'fields' => 'encrypted:array',
        ];
    }

    public function session(): BelongsTo
    {
        return $this->belongsTo(VerificationSession::class, 'session_id');
    }

    public function toIneFields(): IneFields
    {
        return IneFields::fromArray($this->fields ?? []);
    }
}
