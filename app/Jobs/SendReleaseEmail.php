<?php

declare(strict_types=1);

namespace App\Jobs;

use App\Data\MilestoneActivation;
use App\Enums\ReleaseStatus;
use App\Mail\ReleasePublished;
use App\Models\Delegate;
use App\Models\Release;
use App\Models\User;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;
use Illuminate\Support\Facades\Mail;

class SendReleaseEmail implements ShouldQueue
{
    use Queueable;

    public function __construct(
        public readonly Release $release,
        public readonly User $user,
        public readonly ?MilestoneActivation $activation,
    ) {}

    public function handle(): void
    {
        if ($this->release->status() === ReleaseStatus::Draft) {
            return;
        }

        $delegates = $this->user->delegates()->where('is_resigned', false)->orderBy('rank')->get();

        if ($delegates->isEmpty()) {
            return;
        }

        Mail::to($this->user)->send(new ReleasePublished($this->release, $delegates, $this->activation, route('dashboard')));

        Delegate::query()->whereKey($delegates->modelKeys())->update(['notified_at' => now()]);
    }
}
