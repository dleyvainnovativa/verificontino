<?php

namespace App\Services\Ocr;

use App\Contracts\OcrEngine;
use App\Contracts\OcrTextExtractor;
use App\DataObjects\IneFields;

/**
 * Real OCR engine: run the pluggable text extractor over both INE images,
 * then parse the lines into structured fields. The extractor backend
 * (Textract, Tesseract) is chosen by config.
 */
class DocumentOcrEngine implements OcrEngine
{
    public function __construct(
        private readonly OcrTextExtractor $extractor,
        private readonly IneParser $parser,
    ) {
    }

    public function extract(string $frontPath, string $backPath): IneFields
    {
        $frontLines = $this->extractor->lines($frontPath);
        $backLines = $this->extractor->lines($backPath);

        return $this->parser->parse($frontLines, $backLines);
    }
}
