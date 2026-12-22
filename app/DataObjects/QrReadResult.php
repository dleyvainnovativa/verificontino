<?php

namespace App\DataObjects;

/**
 * Outcome of reading the INE back QR. `present` = a QR decoded at all;
 * `isIneQr` = it's the readable qr.ine.mx validation URL. `matchesOcr` is set
 * by the pipeline once it can compare the QR identifier against OCR fields.
 */
final readonly class QrReadResult
{
    public function __construct(
        public bool $present,
        public bool $isIneQr = false,
        public ?string $url = null,
        /** The numeric identifier from the qr.ine.mx path (not personal data). */
        public ?string $identifier = null,
        /** Emission/registration date from the URL, as Y-m-d. */
        public ?string $emissionDate = null,
        /** Raw decoded payload, for audit. */
        public ?string $raw = null,
        /** Whether the QR identifier lines up with the OCR fields (pipeline-set). */
        public ?bool $matchesOcr = null,
        /** @var array<string, mixed> */
        public array $extra = [],
    ) {
    }

    public static function absent(): self
    {
        return new self(present: false);
    }

    public function withMatchesOcr(?bool $matches): self
    {
        return new self(
            present: $this->present,
            isIneQr: $this->isIneQr,
            url: $this->url,
            identifier: $this->identifier,
            emissionDate: $this->emissionDate,
            raw: $this->raw,
            matchesOcr: $matches,
            extra: $this->extra,
        );
    }

    /** @return array<string, mixed> */
    public function toArray(): array
    {
        return [
            'present' => $this->present,
            'is_ine_qr' => $this->isIneQr,
            'url' => $this->url,
            'identifier' => $this->identifier,
            'emission_date' => $this->emissionDate,
            'raw' => $this->raw,
            'matches_ocr' => $this->matchesOcr,
            'extra' => $this->extra,
        ];
    }
}
