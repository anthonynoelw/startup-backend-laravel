<?php

namespace App\Listeners;

use Illuminate\Auth\Events\PasswordReset;

class RevokeTokensOnPasswordReset
{
    /**
     * Revoke all Sanctum tokens when a user's password is reset.
     */
    public function handle(PasswordReset $event): void
    {
        $event->user->tokens()->delete();
    }
}
