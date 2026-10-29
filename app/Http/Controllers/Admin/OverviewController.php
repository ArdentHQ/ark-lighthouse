<?php

declare(strict_types=1);

namespace App\Http\Controllers\Admin;

use App\Data\ActiveSetConfirmations;
use App\Data\AwaitingConfirmation;
use App\Data\ConfirmationHistory;
use App\Data\NetworkStats;
use App\Data\ObservedVersions;
use App\Http\Controllers\Controller;
use App\Models\Release;
use Inertia\Inertia;
use Inertia\Response;

class OverviewController extends Controller
{
    /**
     * Show the admin overview of release adoption across the network. Until a
     * release is published there is nothing to confirm, so no adoption data
     * is sent and the page shows its empty state.
     */
    public function __invoke(): Response
    {
        $release = Release::latestPublished();

        return Inertia::render('admin/overview', [
            'activeSet' => $release ? ActiveSetConfirmations::current($release) : null,
            'awaitingConfirmation' => $release ? AwaitingConfirmation::current($release) : null,
            'observed' => $release ? ObservedVersions::current($release) : null,
            'networkStats' => $release ? NetworkStats::current($release) : null,
            'targetVersion' => $release?->version,
            'confirmationHistory' => $release ? ConfirmationHistory::current($release) : null,
        ]);
    }
}
