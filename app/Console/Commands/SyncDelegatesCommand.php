<?php

declare(strict_types=1);

namespace App\Console\Commands;

use App\Jobs\SyncDelegates;
use App\Models\Delegate;
use Illuminate\Console\Attributes\Description;
use Illuminate\Console\Attributes\Signature;
use Illuminate\Console\Command;

#[Signature('delegates:sync')]
#[Description('Fetch every registered delegate and the active delegate count from the network')]
class SyncDelegatesCommand extends Command
{
    /**
     * Run the sync immediately instead of waiting for the scheduled job.
     */
    public function handle(): int
    {
        SyncDelegates::dispatchSync();

        $this->components->info(sprintf(
            'Synced %d delegates, %d actively forging.',
            Delegate::query()->count(),
            Delegate::activeCount(),
        ));

        return self::SUCCESS;
    }
}
