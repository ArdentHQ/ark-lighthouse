<?php

declare(strict_types=1);

namespace App\Jobs;

use App\Data\MilestoneActivation;
use App\Enums\ReleaseStatus;
use App\Enums\ReleaseType;
use App\Mail\ReleasePublished;
use App\Models\Delegate;
use App\Models\Release;
use App\Models\User;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Foundation\Queue\Queueable;
use Illuminate\Queue\Attributes\DeleteWhenMissingModels;
use Illuminate\Support\Facades\Mail;

#[DeleteWhenMissingModels]
class SendReleaseEmail implements ShouldQueue
{
    use Queueable;

    public function __construct(
        public readonly Release $release,
        public readonly User $user,
        public readonly string $sendId,
    ) {}

    /**
     * Skipped once the release was sent again or unpublished. The draft check
     * also covers a send that saved its id after the release was unpublished.
     */
    public function handle(): void
    {
        if ($this->release->status() === ReleaseStatus::Draft || $this->release->notification_send_id !== $this->sendId) {
            return;
        }

        if ($this->release->type === ReleaseType::Regular && ! $this->user->notify_releases) {
            return;
        }

        $delegates = $this->user->delegates()
            ->where('is_resigned', false)
            ->withExists(['upgrades as has_confirmed' => fn (Builder $query) => $query->whereBelongsTo($this->release)])
            ->orderBy('rank')
            ->get();

        if ($delegates->isEmpty()) {
            return;
        }

        /** @var list<int> $heights */
        $heights = $this->release->milestones()->pluck('height')->all();

        Mail::to($this->user)->send(new ReleasePublished($this->release, $delegates, MilestoneActivation::earliestUpcoming($heights), route('dashboard')));

        $this->release->notifications()->createMany(
            $delegates->map(fn (Delegate $delegate): array => ['user_id' => $this->user->id, 'delegate_id' => $delegate->id])->all(),
        );
    }
}
