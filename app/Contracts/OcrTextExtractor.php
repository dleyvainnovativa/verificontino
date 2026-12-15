<?php

namespace App\Contracts;

/**
 * Raw text extraction from one image. Implementations wrap a real OCR backend
 * (AWS Textract, Tesseract, …). The IneParser turns these lines into
 * structured INE fields.
 */
interface OcrTextExtractor
{
    /**
     * Return the recognized text as an ordered list of lines.
     *
     * @return array<int, string>
     */
    public function lines(string $imagePath): array;
}
