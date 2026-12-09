<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

/** One failed admin sign-in (wrong password, wrong 2FA code or failed passkey). Used to count attempts per IP. */
class LoginFailure extends Model
{
    public const UPDATED_AT = null;

    protected $guarded = [];

    protected function casts(): array
    {
        return ['created_at' => 'datetime'];
    }
}
