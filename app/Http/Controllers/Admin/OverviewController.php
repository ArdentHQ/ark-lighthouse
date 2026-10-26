<?php

declare(strict_types=1);

namespace App\Http\Controllers\Admin;

use App\Data\ActiveSetConfirmations;
use App\Data\ObservedVersions;
use App\Http\Controllers\Controller;
use Inertia\Inertia;
use Inertia\Response;

class OverviewController extends Controller
{
    /**
     * Show the admin overview of release adoption across the network.
     */
    public function __invoke(): Response
    {
        return Inertia::render('admin/overview', [
            'activeSet' => ActiveSetConfirmations::current(),
            'observedVersions' => ObservedVersions::current(),
        ]);
    }
}
