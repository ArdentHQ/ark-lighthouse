<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use App\Models\User;
use App\Notifications\DelegateUnclaimedAfterResigning;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

class DismissUnclaimedDelegateNoticeController extends Controller
{
    /**
     * Hide the banner about a resigned delegate that was unclaimed from the account.
     */
    public function __invoke(Request $request, string $notice): RedirectResponse
    {
        /** @var User $user */
        $user = $request->user();

        $user->unreadNotifications()
            ->where('type', DelegateUnclaimedAfterResigning::class)
            ->findOrFail($notice)
            ->markAsRead();

        return back();
    }
}
