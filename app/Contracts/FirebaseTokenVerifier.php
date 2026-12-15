<?php

namespace App\Contracts;

use App\DataObjects\FirebaseUser;

/**
 * Verifies a Firebase ID token and returns the authenticated identity.
 * Implementations wrap the Firebase Admin SDK; a fake is used for local dev.
 */
interface FirebaseTokenVerifier
{
    /**
     * @throws \RuntimeException when the token is invalid or expired.
     */
    public function verify(string $idToken): FirebaseUser;
}
