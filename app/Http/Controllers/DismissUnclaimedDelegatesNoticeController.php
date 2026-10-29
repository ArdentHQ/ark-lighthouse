<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use App\Models\User;
use App\Notifications\DelegateUnclaimedAfterResigning;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

class DismissUnclaimedDelegatesNoticeController extends Controller
{
    /**
     * Hide the banner about the resigned delegates that were unclaimed from the account.
     */
    public function __invoke(Request $request): RedirectResponse
    {
        /** @var User $user */
        $user = $request->user();

        $user->unreadNotifications()
            ->where('type', DelegateUnclaimedAfterResigning::class)
            ->update(['read_at' => now()]);

        return back();
    }
}
