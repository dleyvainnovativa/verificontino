<?php

namespace App\Contracts;

use App\DataObjects\IneFields;
use App\DataObjects\IneValidationResult;

/**
 * Verificamex is used ONLY to validate the INE against the nominal list
 * (lista nominal). OCR and the selfie↔INE face match are done by the gateway
 * itself (see OcrEngine and FaceMatcher).
 *
 * The gateway depends on this interface, never on Verificamex directly, so
 * the fake can drive development and the real driver swaps in unchanged.
 */
interface VerificamexClient
{
    /** Validate extracted INE fields against the nominal list. */
    public function validateIne(IneFields $fields): IneValidationResult;
}
