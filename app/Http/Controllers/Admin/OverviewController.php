<?php

declare(strict_types=1);

namespace App\Http\Controllers\Admin;

use App\Data\ActiveSetConfirmations;
use App\Data\AwaitingConfirmation;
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
        $hasPublishedRelease = Release::query()->published()->exists();
        $showsFigmaSampleStats = $this->showsFigmaSampleStats();

        return Inertia::render('admin/overview', [
            'activeSet' => match (true) {
                ! $hasPublishedRelease => null,
                $showsFigmaSampleStats => ActiveSetConfirmations::figmaSampleStats(),
                default => ActiveSetConfirmations::current(),
            },
            'observedVersions' => match (true) {
                ! $hasPublishedRelease => null,
                $showsFigmaSampleStats => ObservedVersions::figmaSampleStats(),
                default => ObservedVersions::current(),
            },
            'awaitingConfirmation' => $hasPublishedRelease ? AwaitingConfirmation::current() : null,
        ]);
    }

    /**
     * Whether to show the design's sample stats instead of the real ones.
     */
    private function showsFigmaSampleStats(): bool
    {
        return app()->isLocal() && config()->boolean('app.adoption_overview_figma_sample_stats');
    }
}
