<?php

declare(strict_types=1);

namespace App\Listeners;

use App\Models\User;
use Illuminate\Auth\Events\Login;

class RecordLastLogin
{
    /**
     * Record when the user last logged in, including logins restored from a
     * "remember me" cookie.
     */
    public function handle(Login $event): void
    {
        User::query()
            ->whereKey($event->user->getAuthIdentifier())
            ->update(['last_login_at' => now()]);
    }
}
