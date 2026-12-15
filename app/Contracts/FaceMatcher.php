<?php

namespace App\Contracts;

use App\DataObjects\FaceMatchResult;

/**
 * Biometric 1:1 match between the selfie and the face on the INE. This is the
 * gateway's own component (Verificamex does not do it). The real driver calls
 * a Python face-matching service (YuNet detection + SFace embedding).
 */
interface FaceMatcher
{
    public function match(string $selfiePath, string $inePhotoPath): FaceMatchResult;
}
