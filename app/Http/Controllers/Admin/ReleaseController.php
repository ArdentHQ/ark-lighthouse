<?php

declare(strict_types=1);

namespace App\Http\Controllers\Admin;

use App\Data\ReleaseStats;
use App\Http\Controllers\Controller;
use Inertia\Inertia;
use Inertia\Response;

class ReleaseController extends Controller
{
    /**
     * Show the admin overview of releases and their adoption.
     */
    public function __invoke(): Response
    {
        return Inertia::render('admin/releases', [
            'stats' => ReleaseStats::current(),
        ]);
    }
}
