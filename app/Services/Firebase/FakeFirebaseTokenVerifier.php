<?php

namespace App\Services\Firebase;

use App\Contracts\FirebaseTokenVerifier;
use App\DataObjects\FirebaseUser;

/**
 * Local-dev verifier — no Firebase project needed. The "ID token" is treated
 * as the admin's email, so you can sign in by just entering an email that is
 * on the allowlist. NEVER enable this in production.
 *
 *   FIREBASE_DRIVER=fake
 */
class FakeFirebaseTokenVerifier implements FirebaseTokenVerifier
{
    public function verify(string $idToken): FirebaseUser
    {
        $email = str_contains($idToken, '@') ? trim($idToken) : 'admin@example.com';

        return new FirebaseUser(
            uid: 'fake-'.md5($email),
            email: $email,
            name: ucfirst(strtok($email, '@')),
        );
    }
}
