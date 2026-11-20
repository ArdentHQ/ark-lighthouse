<?php

declare(strict_types=1);

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\SendReleaseRemindersRequest;
use App\Jobs\SendReleaseEmail;
use App\Models\Delegate;
use App\Models\Release;
use App\Models\User;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\JsonResponse;
use Illuminate\Validation\ValidationException;

class ReleaseReminderController extends Controller
{
    /**
     * The delegates still to confirm the release whose owners can be emailed.
     */
    public function index(Release $release): JsonResponse
    {
        abort_if($release->published_at === null, 404);

        $recipients = Delegate::query()
            ->remindableAbout($release)
            ->orderBy('rank')
            ->get(['address', 'username', 'rank']);

        return response()->json([
            'pendingCount' => Delegate::query()->active()->notUpgradedTo($release)->count(),
            'recipients' => $recipients->map(fn (Delegate $delegate): array => [
                'address' => $delegate->address,
                'username' => $delegate->username,
                'rank' => $delegate->rank,
            ]),
        ]);
    }

    /**
     * Email the owners of the selected delegates about the release. An owner
     * of several selected delegates gets a single email covering them all.
     */
    public function store(SendReleaseRemindersRequest $request, Release $release): JsonResponse
    {
        abort_if($release->published_at === null, 409);

        /** @var list<string> $addresses */
        $addresses = $request->validated('delegates');

        $delegates = Delegate::query()
            ->remindableAbout($release)
            ->whereIn('address', $addresses)
            ->pluck('id');

        if ($delegates->count() !== count($addresses)) {
            throw ValidationException::withMessages([
                'delegates' => __('Some recipients can no longer be reminded. Reopen the list and try again.'),
            ]);
        }

        $recipients = User::query()
            ->receivingReleaseEmails($release)
            ->whereHas('delegates', fn (Builder $query) => $query->whereKey($delegates))
            ->get();

        $sendId = $release->currentNotificationSend();

        $recipients->each(fn (User $user) => SendReleaseEmail::dispatch($release, $user, $sendId));

        return response()->json(['delegateCount' => $delegates->count()]);
    }
}
