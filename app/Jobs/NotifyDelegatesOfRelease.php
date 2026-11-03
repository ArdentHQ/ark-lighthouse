<?php

declare(strict_types=1);

namespace App\Jobs;

use App\Data\MilestoneActivation;
use App\Enums\ReleaseStatus;
use App\Enums\ReleaseType;
use App\Models\Release;
use App\Models\User;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Foundation\Queue\Queueable;
use Illuminate\Queue\Attributes\DeleteWhenMissingModels;
use Illuminate\Support\Str;

#[DeleteWhenMissingModels]
class NotifyDelegatesOfRelease implements ShouldQueue
{
    use Queueable;

    private const int BATCH_SIZE = 100;

    private const int BATCH_INTERVAL_MINUTES = 5;

    public function __construct(public readonly Release $release) {}

    /**
     * The send id is saved before any email is queued, so emails from an
     * earlier or concurrent send of the release never see their own id and
     * skip themselves.
     */
    public function handle(): void
    {
        if ($this->release->status() === ReleaseStatus::Draft) {
            return;
        }

        $sendId = (string) Str::uuid();
        $this->release->forceFill(['notification_send_id' => $sendId])->save();

        /** @var list<int> $heights */
        $heights = $this->release->milestones()->pluck('height')->all();
        $activation = MilestoneActivation::nearest($heights);
        $startsAt = now();

        User::query()
            ->whereNotNull('email_verified_at')
            ->when($this->release->type === ReleaseType::Regular, fn (Builder $query) => $query->where('notify_releases', true))
            ->whereHas('delegates', fn (Builder $query) => $query->where('is_resigned', false))
            ->lazyById(self::BATCH_SIZE)
            ->values()
            ->each(fn (User $user, int $index) => SendReleaseEmail::dispatch($this->release, $user, $activation, $sendId)
                ->delay($startsAt->copy()->addMinutes(intdiv($index, self::BATCH_SIZE) * self::BATCH_INTERVAL_MINUTES)));
    }
}
