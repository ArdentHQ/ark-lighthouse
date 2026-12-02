<?php

declare(strict_types=1);

namespace App\Actions\Delegates;

use App\Models\Delegate;
use App\Models\User;
use App\Notifications\ActiveSetChangedNotification;
use App\Notifications\DelegateActiveSetChangedNotification;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Notification;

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
            ->where('is_resigned', false)
            ->with(['users' => fn (BelongsToMany $query) => $query
                ->whereNotNull('email_verified_at')
                ->where('notify_active_set_changes', true)])
            ->orderBy('username')
            ->get();

        $rankByAddress = array_flip($addresses);

        $delegates->flatMap(fn (Delegate $delegate) => $delegate->users)
            ->unique('id')
            ->each(function (User $user) use ($delegates, $joined, $round, $rankByAddress): void {
                [$joinedDelegates, $leftDelegates] = $delegates
                    ->filter(fn (Delegate $delegate): bool => $delegate->users->contains($user))
                    ->partition(fn (Delegate $delegate): bool => in_array($delegate->address, $joined, true));

                $this->notify($user, $round, $joinedDelegates->values(), $leftDelegates->values(), $rankByAddress);
            });
    }

    /**
     * @param  Collection<int, Delegate>  $joined
     * @param  Collection<int, Delegate>  $left
     * @param  array<string, int>  $rankByAddress  Zero-based index of each address in the round's sorted addresses list.
     */
    private function notify(User $user, int $round, Collection $joined, Collection $left, array $rankByAddress): void
    {
        Notification::send($user, new ActiveSetChangedNotification($round, $joined, $left));

        if (! $user->notify_by_email) {
            return;
        }

        $joined->each(fn (Delegate $delegate) => $this->notifyDelegateChange($user, $delegate, true, $rankByAddress));
        $left->each(fn (Delegate $delegate) => $this->notifyDelegateChange($user, $delegate, false, $rankByAddress));
    }

    /**
     * @param  array<string, int>  $rankByAddress
     */
    private function notifyDelegateChange(User $user, Delegate $delegate, bool $hasJoined, array $rankByAddress): void
    {
        $rank = ($rankByAddress[$delegate->address] ?? 0) + 1;

        Notification::send($user, new DelegateActiveSetChangedNotification($delegate, $hasJoined, $rank));
    }
}
