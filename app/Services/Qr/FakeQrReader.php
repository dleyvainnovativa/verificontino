<?php

namespace App\Services\Qr;

use App\Contracts\QrReader;
use App\DataObjects\QrReadResult;

/**
 * Deterministic QR reader for building and testing without a real decoder.
 * Drive it with config('verification.qr.fake_scenario'):
 *
 *   'present' → a valid readable INE QR (qr.ine.mx URL)
 *   'absent'  → no QR decoded
 *   'foreign' → a QR decoded, but not the INE validation URL
 */
class FakeQrReader implements QrReader
{
    public function __construct(
        private readonly IneQrParser $parser,
        private readonly string $scenario = 'present',
    ) {
    }

    public function read(string $imagePath): QrReadResult
    {
        return match ($this->scenario) {
            'absent' => QrReadResult::absent(),
            'foreign' => $this->parser->parse('ENCRYPTED-NON-INE-PAYLOAD'),
            default => $this->parser->parse('https://qr.ine.mx/058110665358100150547083/20160903/'),
        };
    }
}
