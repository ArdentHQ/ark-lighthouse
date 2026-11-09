<?php

declare(strict_types=1);

namespace App\Actions\Delegates;

use App\Enums\NotificationKind;
use App\Mail\ActiveSetChanged;
use App\Models\Delegate;
use App\Models\User;
use App\Notifications\CenterNotification;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Mail;

class NotifyActiveSetChanges
{
    public const string ACTIVE_SET_CACHE_KEY = 'delegates.active_set';

    /**
     * Compare the delegates forging in a new round against the last round seen
     * and let the owners of the delegates that joined or left the active set
     * know. The first round seen only becomes the one to compare against. After
     * missed rounds the next one is compared against the last round seen, so
     * only the net change is notified. A round no newer than the last one seen
     * is a late or repeated delivery and is ignored.
     *
     * @param  list<string>  $addresses  The round's delegates, by most vote balance first.
     */
    public function handle(int $round, array $addresses): void
    {
        /** @var array{round: int, addresses: list<string>}|null $previous */
        $previous = Cache::get(self::ACTIVE_SET_CACHE_KEY);

        if ($previous !== null && $round <= $previous['round']) {
            return;
        }

        $activeCount = Delegate::activeCount();
        $activeSet = $activeCount > 0 ? array_slice($addresses, 0, $activeCount) : $addresses;

        Cache::forever(self::ACTIVE_SET_CACHE_KEY, ['round' => $round, 'addresses' => $activeSet]);

        if ($previous === null) {
            return;
        }

        $joined = array_values(array_diff($activeSet, $previous['addresses']));
        $left = array_values(array_diff($previous['addresses'], $activeSet));

        if ($joined === [] && $left === []) {
            return;
        }

        $delegates = Delegate::query()
            ->whereIn('address', [...$joined, ...$left])
            ->with(['users' => fn (BelongsToMany $query) => $query
                ->whereNotNull('email_verified_at')
                ->where('notify_active_set_changes', true)])
            ->orderBy('username')
            ->get();

        $delegates->flatMap(fn (Delegate $delegate) => $delegate->users)
            ->unique('id')
            ->each(function (User $user) use ($delegates, $joined, $round): void {
                [$joinedDelegates, $leftDelegates] = $delegates
                    ->filter(fn (Delegate $delegate): bool => $delegate->users->contains($user))
                    ->partition(fn (Delegate $delegate): bool => in_array($delegate->address, $joined, true));

                $this->notify($user, $round, $joinedDelegates->values(), $leftDelegates->values());
            });
    }

    /**
     * @param  Collection<int, Delegate>  $joined
     * @param  Collection<int, Delegate>  $left
     */
    private function notify(User $user, int $round, Collection $joined, Collection $left): void
    {
        $joined->each(fn (Delegate $delegate) => $user->notify(new CenterNotification(
            NotificationKind::DelegateJoinedActiveSet,
            __(':username joined the active set in round :round.', ['username' => $delegate->displayName(), 'round' => number_format($round)]),
        )));

        $left->each(fn (Delegate $delegate) => $user->notify(new CenterNotification(
            NotificationKind::DelegateLeftActiveSet,
            __(':username left the active set in round :round.', ['username' => $delegate->displayName(), 'round' => number_format($round)]),
        )));

        Mail::to($user)->queue(new ActiveSetChanged($round, $joined, $left, route('dashboard')));
    }
}
