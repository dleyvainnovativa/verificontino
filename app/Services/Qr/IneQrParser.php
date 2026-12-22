<?php

namespace App\Services\Qr;

use App\DataObjects\QrReadResult;
use DateTime;

/**
 * Turns a decoded QR payload into a structured result. The readable INE QR is
 * a URL like:
 *
 *   https://qr.ine.mx/058110665358100150547083/20160903/
 *
 * where the first path segment is an INE-side identifier and the second is an
 * emission/registration date (YYYYMMDD). Anything else that decodes (e.g. one
 * of the encrypted codes) is reported as present-but-not-an-INE-URL.
 */
class IneQrParser
{
    private const INE_URL = '#^https?://qr\.ine\.mx/(\d+)/(\d{8})#i';

    public function parse(?string $text): QrReadResult
    {
        $text = $text !== null ? trim($text) : '';
        if ($text === '') {
            return QrReadResult::absent();
        }

        if (preg_match(self::INE_URL, $text, $m)) {
            $date = DateTime::createFromFormat('Ymd', $m[2]);

            return new QrReadResult(
                present: true,
                isIneQr: true,
                url: $text,
                identifier: $m[1],
                emissionDate: $date ? $date->format('Y-m-d') : null,
                raw: $text,
            );
        }

        // Decoded something, but not the readable INE URL.
        return new QrReadResult(present: true, isIneQr: false, raw: $text);
    }
}
