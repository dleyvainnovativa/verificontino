<?php

namespace App\Contracts;

use App\DataObjects\IneFields;

/**
 * Extracts structured INE fields from the two credential images. We own this
 * step; implementations may wrap Tesseract, AWS Textract, Google Vision, etc.
 */
interface OcrEngine
{
    public function extract(string $frontPath, string $backPath): IneFields;
}
