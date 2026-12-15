<?php

namespace App\DataObjects;

/** The identity extracted from a verified Firebase ID token. */
final readonly class FirebaseUser
{
    public function __construct(
        public string $uid,
        public ?string $email = null,
        public ?string $name = null,
    ) {
    }
}
