<?php

declare(strict_types=1);

namespace App\Jobs;

use App\Enums\ReleaseStatus;
use App\Models\Release;
use App\Models\User;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;
use Illuminate\Queue\Attributes\DeleteWhenMissingModels;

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
     * skip themselves. The emails announce the milestones, so they are not
     * announced again on their own.
     */
    public function handle(): void
    {
        if ($this->release->status() === ReleaseStatus::Draft) {
            return;
        }

        $sendId = $this->release->startNotificationSend();

        $this->release->recordAnnouncedMilestones();

        $startsAt = now();

        User::query()
            ->receivingReleaseEmails($this->release)
            ->lazyById(self::BATCH_SIZE)
            ->each(fn (User $user, int $index) => SendReleaseEmail::dispatch($this->release, $user, $sendId)
                ->delay($startsAt->copy()->addMinutes(intdiv($index, self::BATCH_SIZE) * self::BATCH_INTERVAL_MINUTES)));
    }
}
