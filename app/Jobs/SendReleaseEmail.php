<?php

declare(strict_types=1);

namespace App\Jobs;

use App\Data\MilestoneActivation;
use App\Enums\ReleaseStatus;
use App\Mail\ReleasePublished;
use App\Models\Delegate;
use App\Models\Release;
use App\Models\User;
use Illuminate\Bus\Batchable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;
use Illuminate\Queue\Middleware\SkipIfBatchCancelled;
use Illuminate\Support\Facades\Mail;

class SendReleaseEmail implements ShouldQueue
{
    use Batchable, Queueable;

    public function __construct(
        public readonly Release $release,
        public readonly User $user,
        public readonly ?MilestoneActivation $activation,
        public readonly bool $isUpdate = false,
    ) {}

    /**
     * @return list<object>
     */
    public function middleware(): array
    {
        return [new SkipIfBatchCancelled];
    }

    public function handle(): void
    {
        if ($this->release->status() === ReleaseStatus::Draft) {
            return;
        }

        $delegates = $this->user->delegates()->where('is_resigned', false)->orderBy('rank')->get();

        if ($delegates->isEmpty()) {
            return;
        }

        Mail::to($this->user)->send(new ReleasePublished($this->release, $delegates, $this->activation, route('dashboard'), $this->isUpdate));

        $this->release->notifications()->createMany(
            $delegates->map(fn (Delegate $delegate): array => ['delegate_id' => $delegate->id])->all(),
        );
    }
}
