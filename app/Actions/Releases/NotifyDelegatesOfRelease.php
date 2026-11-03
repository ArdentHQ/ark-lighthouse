<?php

declare(strict_types=1);

namespace App\Actions\Releases;

use App\Data\MilestoneActivation;
use App\Enums\ReleaseType;
use App\Mail\ReleasePublished;
use App\Models\Delegate;
use App\Models\Milestone;
use App\Models\Release;
use App\Models\User;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Support\Facades\Mail;

class NotifyDelegatesOfRelease
{
    /**
     * Email every verified user managing an unresigned delegate. Network
     * upgrades are mandatory, so only regular releases respect the user's
     * preference.
     */
    public function handle(Release $release): void
    {
        $activation = MilestoneActivation::nearest(array_values($release->milestones->map(fn (Milestone $milestone): int => $milestone->height)->all()));
        $unresigned = fn (Builder|BelongsToMany $query) => $query->where('is_resigned', false);

        $users = User::query()
            ->whereNotNull('email_verified_at')
            ->when($release->type === ReleaseType::Regular, fn (Builder $query) => $query->where('notify_releases', true))
            ->whereHas('delegates', $unresigned)
            ->with(['delegates' => fn (BelongsToMany $query) => $unresigned($query)->orderBy('rank')])
            ->get();

        $users->each(fn (User $user) => Mail::to($user)->queue(
            new ReleasePublished($release, $user->delegates, $activation, route('dashboard')),
        ));

        Delegate::query()
            ->whereKey($users->flatMap(fn (User $user): array => $user->delegates->modelKeys()))
            ->update(['notified_at' => now()]);
    }
}
