<?php

declare(strict_types=1);

namespace App\Console\Commands;

use App\Jobs\ObserveDelegateVersions;
use App\Models\Delegate;
use Illuminate\Console\Attributes\Description;
use Illuminate\Console\Attributes\Signature;
use Illuminate\Console\Command;

#[Signature('delegates:observe-versions')]
#[Description('Estimate the Core version each delegate runs from the relay log and network peers')]
class ObserveDelegateVersionsCommand extends Command
{
    /**
     * Run the observation immediately instead of waiting for the scheduled job.
     */
    public function handle(): int
    {
        ObserveDelegateVersions::dispatchSync();

        $this->components->info(sprintf(
            'Observed %d delegates with a single IP, %d with a known version.',
            Delegate::query()->whereNotNull('observed_ip')->count(),
            Delegate::query()->whereNotNull('observed_version')->count(),
        ));

        return self::SUCCESS;
    }
}
