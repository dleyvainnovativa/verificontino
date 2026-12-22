<?php

namespace App\Services\Qr;

use App\Contracts\QrReader;
use App\DataObjects\QrReadResult;
use RuntimeException;
use Throwable;

/**
 * Real QR reader using the pure-PHP ZXing port
 * (khanamiryan/qrcode-detector-decoder) — no system binaries, consistent with
 * our preference for pure-PHP libraries.
 *
 * Install:  composer require khanamiryan/qrcode-detector-decoder
 * Enable:   QR_DRIVER=php  in .env
 *
 * The decoder reads the most legible QR in the image. On a clear, cropped INE
 * back that's the readable qr.ine.mx URL; the encrypted codes won't decode to
 * anything useful, which is fine — we only need the authenticity signal.
 */
class PhpQrReader implements QrReader
{
    public function __construct(
        private readonly IneQrParser $parser,
    ) {
    }

    public function read(string $imagePath): QrReadResult
    {
        if (! class_exists(\Zxing\QrReader::class)) {
            throw new RuntimeException(
                'QR decoder not installed. Run "composer require khanamiryan/qrcode-detector-decoder", or set QR_DRIVER=fake.'
            );
        }

        $text = null;
        try {
            $decoder = new \Zxing\QrReader($imagePath);
            $decoded = $decoder->text();
            $text = is_string($decoded) && $decoded !== '' ? $decoded : null;
        } catch (Throwable $e) {
            // Unreadable image / no QR — treat as absent, don't fail the pipeline.
            $text = null;
        }

        return $this->parser->parse($text);
    }
}
