<?php

declare(strict_types=1);

namespace App\Http\Controllers\Admin;

use App\Data\ActiveSetConfirmations;
use App\Data\AwaitingConfirmation;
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
        $latestVersion = Release::query()->published()->latest('published_at')->value('version');
        $hasPublishedRelease = $latestVersion !== null;

        return Inertia::render('admin/overview', [
            'latestVersion' => $latestVersion,
            'activeSet' => $hasPublishedRelease ? ActiveSetConfirmations::current() : null,
            'awaitingConfirmation' => $hasPublishedRelease ? AwaitingConfirmation::current() : null,
        ]);
    }
}
