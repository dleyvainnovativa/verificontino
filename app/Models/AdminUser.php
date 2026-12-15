<?php

namespace App\Models;

use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;

/**
 * A dashboard operator. Authentication is delegated to Firebase; the local
 * record maps a Firebase UID to a session-authenticatable user for the
 * 'admin' guard.
 */
class AdminUser extends Authenticatable
{
    use Notifiable;

    protected $fillable = [
        'firebase_uid',
        'email',
        'name',
        'last_login_at',
    ];

    protected function casts(): array
    {
        return [
            'last_login_at' => 'datetime',
        ];
    }
}
