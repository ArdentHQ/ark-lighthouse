<?php

declare(strict_types=1);

namespace App\Actions\Delegates;

use App\Models\Delegate;
use App\Models\User;
use App\Notifications\DelegateUnclaimedAfterResigning;

class UnclaimResignedDelegates
{
    /**
     * Remove resigned delegates from every account that claimed them and let
     * each of those users know, since resignation is permanent and a resigned
     * delegate cannot stay claimed.
     */
    public function handle(): void
    {
        Delegate::query()
            ->where('is_resigned', true)
            ->claimed()
            ->with('users')
            ->each(function (Delegate $delegate): void {
                $delegate->users->each(fn (User $user) => $user->notify(new DelegateUnclaimedAfterResigning($delegate)));

                $delegate->users()->detach();
            });
    }
}
