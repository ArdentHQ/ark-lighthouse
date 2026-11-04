<?php

declare(strict_types=1);

namespace App\Jobs;

use App\Data\BlockRate;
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
use Illuminate\Queue\Attributes\Backoff;
use Illuminate\Queue\Attributes\DeleteWhenMissingModels;
use Illuminate\Queue\Attributes\Tries;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Mail;
use Throwable;

#[DeleteWhenMissingModels]
#[Tries(3)]
#[Backoff(60, 300)]
class SendReleaseEmail implements ShouldQueue
{
    use Queueable;

    public function __construct(
        public readonly Release $release,
        public readonly User $user,
        public readonly string $sendId,
        public readonly ?BlockRate $blockRate = null,
    ) {}

    /**
     * Skipped once the release was sent again or unpublished. The draft check
     * also covers a send that saved its id after the release was unpublished.
     *
     * @throws Throwable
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

        $mail = new ReleasePublished($this->release, $delegates, MilestoneActivation::earliestUpcoming($heights, $this->blockRate), route('dashboard'));

        try {
            Mail::to($this->user)->send($mail);
        } catch (Throwable $exception) {
            Log::warning('Release email attempt failed', [...$this->logContext(), 'attempt' => $this->attempts(), 'error' => $exception->getMessage()]);

            throw $exception;
        }

        $this->release->notifications()->createMany(
            $delegates->map(fn (Delegate $delegate): array => ['user_id' => $this->user->id, 'delegate_id' => $delegate->id])->all(),
        );
    }

    public function failed(?Throwable $exception): void
    {
        Log::error('Release email was not sent', [...$this->logContext(), 'error' => $exception?->getMessage()]);
    }

    /**
     * @return array{release_id: int, user_id: int, send_id: string}
     */
    private function logContext(): array
    {
        return ['release_id' => $this->release->id, 'user_id' => $this->user->id, 'send_id' => $this->sendId];
    }
}
