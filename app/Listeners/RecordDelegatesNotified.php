<?php

declare(strict_types=1);

namespace App\Listeners;

use App\Mail\ReleasePublished;
use App\Models\Delegate;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Mail\Events\MessageSent;

class RecordDelegatesNotified
{
    public function handle(MessageSent $event): void
    {
        $delegates = $event->data['delegates'] ?? null;

        if (($event->data['__laravel_mailable'] ?? null) !== ReleasePublished::class || ! $delegates instanceof Collection) {
            return;
        }

        Delegate::query()
            ->whereKey($delegates->modelKeys())
            ->update(['notified_at' => now()]);
    }
}
