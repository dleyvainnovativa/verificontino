<?php

namespace App\Contracts;

use App\DataObjects\QrReadResult;

/**
 * Reads the QR code on the back of an INE for an authenticity cross-check.
 *
 * NOTE: the *readable* INE QR is only a validation URL (qr.ine.mx/...), never
 * the citizen's personal data — those codes are encrypted and only the INE's
 * own app can decrypt them. So this never replaces OCR; it confirms a real INE
 * QR is present and lets us cross-check its identifier against the OCR fields.
 */
interface QrReader
{
    public function read(string $imagePath): QrReadResult;
}
