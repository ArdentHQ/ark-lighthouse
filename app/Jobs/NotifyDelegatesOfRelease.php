<?php

declare(strict_types=1);

namespace App\Jobs;

use App\Data\MilestoneActivation;
use App\Enums\ReleaseType;
use App\Models\Release;
use App\Models\User;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Foundation\Queue\Queueable;
use Illuminate\Support\Facades\Bus;

class NotifyDelegatesOfRelease implements ShouldQueue
{
    use Queueable;

    private const int BATCH_SIZE = 100;

    private const int BATCH_INTERVAL_MINUTES = 5;

    public function __construct(
        public readonly Release $release,
        public readonly bool $isUpdate = false,
    ) {}

    public function handle(): void
    {
        $this->release->cancelPendingNotifications();

        /** @var list<int> $heights */
        $heights = $this->release->milestones()->pluck('height')->all();
        $activation = MilestoneActivation::nearest($heights);
        $startsAt = now();

        $emails = User::query()
            ->whereNotNull('email_verified_at')
            ->when($this->release->type === ReleaseType::Regular, fn (Builder $query) => $query->where('notify_releases', true))
            ->whereHas('delegates', fn (Builder $query) => $query->where('is_resigned', false))
            ->lazyById(self::BATCH_SIZE)
            ->values()
            ->map(fn (User $user, int $index): SendReleaseEmail => new SendReleaseEmail($this->release, $user, $activation, $this->isUpdate)
                ->delay($startsAt->copy()->addMinutes(intdiv($index, self::BATCH_SIZE) * self::BATCH_INTERVAL_MINUTES)))
            ->all();

        $batch = $emails === [] ? null : Bus::batch($emails)
            ->name("Release {$this->release->version} emails")
            ->allowFailures()
            ->dispatch();

        $this->release->forceFill(['notification_batch_id' => $batch?->id])->save();
    }
}
