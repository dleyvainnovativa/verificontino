<?php

namespace App\Services\Ocr;

use App\Contracts\OcrEngine;
use App\DataObjects\IneFields;

/**
 * Deterministic OCR stand-in. Returns a plausible, valid INE field set so the
 * rest of the pipeline can run end-to-end before a real OCR engine is wired.
 *
 * Set config('verification.ocr.fake_unreadable') = true to simulate OCR that
 * couldn't recover the minimum fields (exercises the OCR-failure branch).
 */
class FakeOcrEngine implements OcrEngine
{
    public function __construct(
        private readonly bool $unreadable = false,
    ) {
    }

    public function extract(string $frontPath, string $backPath): IneFields
    {
        if ($this->unreadable) {
            return new IneFields(
                fullName: null,
                raw: ['_fake' => true, '_unreadable' => true],
            );
        }

        return new IneFields(
            fullName: 'JUAN PEREZ LOPEZ',
            curp: 'PELJ900101HVZRPN01',
            claveElector: 'PRLPJN90010130H800',
            cic: '1234567890123',
            idCitizen: '0987654321',
            model: 'E',
            ocrCode: '0987654321',
            emissionNumber: '01',
            registrationYear: '2019',
            validUntil: '2029',
            raw: ['_fake' => true],
        );
    }
}
