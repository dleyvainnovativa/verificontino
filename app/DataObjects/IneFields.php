<?php

namespace App\DataObjects;

/**
 * The fields extracted from an INE credential by our OCR step. This is the
 * structured payload we hand to Verificamex for nominal-list validation —
 * never the raw images.
 *
 * `cic`, `idCitizen` and `model` are what the Verificamex nominal-list
 * endpoint needs; they come from the MRZ on the back of the credential.
 * All fields are nullable because OCR may not recover every one.
 */
final readonly class IneFields
{
    public function __construct(
        public ?string $fullName = null,
        public ?string $curp = null,
        public ?string $claveElector = null,
        public ?string $cic = null,
        public ?string $idCitizen = null,
        /** MRZ model: "E" or "D". */
        public ?string $model = null,
        public ?string $ocrCode = null,
        public ?string $emissionNumber = null,
        public ?string $registrationYear = null,
        public ?string $validUntil = null,
        /** @var array<string, mixed> Raw OCR output for audit/debugging. */
        public array $raw = [],
    ) {
    }

    /** @param array<string, mixed> $data */
    public static function fromArray(array $data): self
    {
        return new self(
            fullName: $data['full_name'] ?? null,
            curp: $data['curp'] ?? null,
            claveElector: $data['clave_elector'] ?? null,
            cic: $data['cic'] ?? null,
            idCitizen: $data['id_citizen'] ?? null,
            model: $data['model'] ?? null,
            ocrCode: $data['ocr_code'] ?? null,
            emissionNumber: $data['emission_number'] ?? null,
            registrationYear: $data['registration_year'] ?? null,
            validUntil: $data['valid_until'] ?? null,
            raw: $data['raw'] ?? [],
        );
    }

    /** @return array<string, mixed> */
    public function toArray(): array
    {
        return [
            'full_name' => $this->fullName,
            'curp' => $this->curp,
            'clave_elector' => $this->claveElector,
            'cic' => $this->cic,
            'id_citizen' => $this->idCitizen,
            'model' => $this->model,
            'ocr_code' => $this->ocrCode,
            'emission_number' => $this->emissionNumber,
            'registration_year' => $this->registrationYear,
            'valid_until' => $this->validUntil,
            'raw' => $this->raw,
        ];
    }

    /**
     * Whether OCR recovered the minimum fields the Verificamex nominal-list
     * endpoint needs (CIC and citizen id from the MRZ).
     */
    public function hasMinimumForValidation(): bool
    {
        return filled($this->cic) && filled($this->idCitizen);
    }
}
