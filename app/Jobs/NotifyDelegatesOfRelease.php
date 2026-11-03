<?php

declare(strict_types=1);

namespace App\Jobs;

use App\Data\MilestoneActivation;
use App\Enums\ReleaseType;
use App\Mail\ReleasePublished;
use App\Models\Milestone;
use App\Models\Release;
use App\Models\User;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Foundation\Queue\Queueable;
use Illuminate\Support\Facades\Mail;

class NotifyDelegatesOfRelease implements ShouldQueue
{
    use Queueable;

    private const int BATCH_SIZE = 100;

    private const int BATCH_INTERVAL_MINUTES = 5;

    public function __construct(public readonly Release $release) {}

    public function handle(): void
    {
        $activation = MilestoneActivation::nearest(array_values($this->release->milestones->map(fn (Milestone $milestone): int => $milestone->height)->all()));
        $excludeResigned = fn (Builder|BelongsToMany $query) => $query->where('is_resigned', false);

        User::query()
            ->whereNotNull('email_verified_at')
            ->when($this->release->type === ReleaseType::Regular, fn (Builder $query) => $query->where('notify_releases', true))
            ->whereHas('delegates', $excludeResigned)
            ->with(['delegates' => fn (BelongsToMany $query) => $excludeResigned($query)->orderBy('rank')])
            ->chunkById(self::BATCH_SIZE, function (Collection $users, int $batch) use ($activation): void {
                $sendAt = now()->addMinutes(($batch - 1) * self::BATCH_INTERVAL_MINUTES);

                $users->each(fn (User $user) => Mail::to($user)->queue(
                    new ReleasePublished($this->release, $user->delegates, $activation, route('dashboard'))->delay($sendAt),
                ));
            });
    }
}
