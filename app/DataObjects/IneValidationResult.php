<?php

namespace App\DataObjects;

/**
 * Result of validating the extracted INE fields against the registry via
 * Verificamex. Shaped on how Mexican INE-verification services generally
 * respond: an overall verdict plus a per-field breakdown.
 */
final readonly class IneValidationResult
{
    public function __construct(
        public bool $valid,
        /** e.g. "vigente", "no_vigente", "no_encontrado". */
        public string $status,
        /** @var array<string, bool|string> Per-field checks from the registry. */
        public array $fields = [],
        /** e.g. "total", "partial", "none". */
        public ?string $matchType = null,
        /** @var array<string, mixed> Raw provider response for audit. */
        public array $raw = [],
    ) {
    }

    /** @param array<string, mixed> $data */
    public static function fromArray(array $data): self
    {
        return new self(
            valid: (bool) ($data['valid'] ?? false),
            status: $data['status'] ?? 'unknown',
            fields: $data['fields'] ?? [],
            matchType: $data['match_type'] ?? null,
            raw: $data['raw'] ?? [],
        );
    }

    /** @return array<string, mixed> */
    public function toArray(): array
    {
        return [
            'valid' => $this->valid,
            'status' => $this->status,
            'fields' => $this->fields,
            'match_type' => $this->matchType,
            'raw' => $this->raw,
        ];
    }
}
