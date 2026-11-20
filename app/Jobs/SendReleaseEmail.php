<?php

declare(strict_types=1);

namespace App\Jobs;

use App\Data\MilestoneActivation;
use App\Enums\ReleaseStatus;
use App\Enums\ReleaseType;
use App\Models\Delegate;
use App\Models\Release;
use App\Models\User;
use App\Notifications\ReleasePublishedNotification;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Foundation\Queue\Queueable;
use Illuminate\Notifications\SendQueuedNotifications;
use Illuminate\Queue\Attributes\Backoff;
use Illuminate\Queue\Attributes\DeleteWhenMissingModels;
use Illuminate\Queue\Attributes\Tries;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Notification;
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
    ) {}

    /**
     * @throws Throwable
     */
    public function handle(): void
    {
        try {
            $this->send();
        } catch (Throwable $exception) {
            Log::warning('Release email attempt failed', [...$this->logContext(), 'attempt' => $this->attempts(), 'error' => $exception->getMessage()]);

            throw $exception;
        }
    }

    public function failed(?Throwable $exception): void
    {
        Log::error('Release email was not sent', [...$this->logContext(), 'error' => $exception?->getMessage()]);
    }

    /**
     * Skipped once the release was sent again or unpublished. The draft check
     * also covers a send that saved its id after the release was unpublished.
     */
    private function send(): void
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

        $activation = MilestoneActivation::earliestUpcoming($heights);

        $notification = new ReleasePublishedNotification($this->release, $delegates, $activation);

        // Sent outside the transaction so SMTP never holds it open, while the center entry and records commit together.
        if ($this->user->notify_by_email) {
            Notification::sendNow($this->user, $notification, ['mail']);
        }

        DB::transaction(function () use ($notification, $delegates): void {
            Notification::sendNow($this->user, $notification, ['database']);

            $this->release->notifications()->createMany(
                $delegates->map(fn (Delegate $delegate): array => ['user_id' => $this->user->id, 'delegate_id' => $delegate->id])->all(),
            );
        });

        // One job per app, so a failing webhook is retried without posting to the others again.
        foreach ($this->user->chatWebhookChannels() as $channel) {
            dispatch(new SendQueuedNotifications(collect([$this->user]), $notification, [$channel]));
        }
    }

    /**
     * @return array{release_id: int, user_id: int, send_id: string}
     */
    private function logContext(): array
    {
        return ['release_id' => $this->release->id, 'user_id' => $this->user->id, 'send_id' => $this->sendId];
    }
}
