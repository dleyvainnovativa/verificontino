<?php

namespace App\Services\Firebase;

use App\Contracts\FirebaseTokenVerifier;
use App\DataObjects\FirebaseUser;
use Kreait\Firebase\Contract\Auth as FirebaseAuth;
use RuntimeException;
use Throwable;

/**
 * Verifies Firebase ID tokens with the Firebase Admin SDK.
 *
 *   composer require kreait/laravel-firebase
 *   FIREBASE_CREDENTIALS=/path/to/service-account.json   (or GOOGLE_APPLICATION_CREDENTIALS)
 *
 * The kreait/laravel-firebase package binds Kreait\Firebase\Contract\Auth in
 * the container; this class is injected with it.
 */
class KreaitFirebaseTokenVerifier implements FirebaseTokenVerifier
{
    public function __construct(
        private readonly FirebaseAuth $auth,
    ) {
    }

    public function verify(string $idToken): FirebaseUser
    {
        try {
            $verified = $this->auth->verifyIdToken($idToken);
        } catch (Throwable $e) {
            throw new RuntimeException('Invalid Firebase token: '.$e->getMessage(), previous: $e);
        }

        $claims = $verified->claims();

        return new FirebaseUser(
            uid: (string) $claims->get('sub'),
            email: $claims->get('email'),
            name: $claims->get('name'),
        );
    }
}
