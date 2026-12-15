<?php

namespace App\Services\Ocr;

use App\Contracts\OcrTextExtractor;
use RuntimeException;
use Symfony\Component\Process\Process;

/**
 * Tesseract text extraction via the `tesseract` binary — the self-hosted /
 * offline option.
 *
 *   apt-get install tesseract-ocr tesseract-ocr-spa
 *   OCR_DRIVER=document  OCR_TEXT_DRIVER=tesseract  OCR_TESSERACT_LANG=spa
 *
 * PSM 6 treats the image as a single uniform block, which suits ID cards.
 */
class TesseractTextExtractor implements OcrTextExtractor
{
    public function __construct(
        private readonly string $lang = 'spa',
        private readonly string $binary = 'tesseract',
    ) {
    }

    public function lines(string $imagePath): array
    {
        $process = new Process([
            $this->binary, $imagePath, 'stdout',
            '-l', $this->lang,
            '--psm', '6',
        ]);
        $process->run();

        if (! $process->isSuccessful()) {
            throw new RuntimeException('Tesseract failed: '.$process->getErrorOutput());
        }

        $lines = preg_split('/\r?\n/', trim($process->getOutput())) ?: [];

        return array_values(array_filter($lines, static fn ($l) => trim($l) !== ''));
    }
}
