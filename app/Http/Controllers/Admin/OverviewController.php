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
     * is sent and the page shows its empty state. Otherwise the adoption data
     * is deferred so the page can show its loading state while it is gathered.
     */
    public function __invoke(): Response
    {
        $release = Release::latestPublished();

        if ($release === null) {
            return Inertia::render('admin/overview', [
                'activeSet' => null,
                'awaitingConfirmation' => null,
                'observed' => null,
                'networkStats' => null,
                'targetVersion' => null,
                'confirmationHistory' => null,
            ]);
        }

        return Inertia::render('admin/overview', [
            'activeSet' => Inertia::defer(fn (): ActiveSetConfirmations => ActiveSetConfirmations::current($release)),
            'awaitingConfirmation' => Inertia::defer(fn (): AwaitingConfirmation => AwaitingConfirmation::current($release)),
            'observed' => Inertia::defer(fn (): ObservedVersions => ObservedVersions::current($release)),
            'networkStats' => Inertia::defer(fn (): NetworkStats => NetworkStats::current($release)),
            'targetVersion' => $release->version,
            'confirmationHistory' => Inertia::defer(fn (): ConfirmationHistory => ConfirmationHistory::current($release)),
        ]);
    }
}
