<?php

declare(strict_types=1);

namespace App\Http\Controllers\Admin;

use App\Data\DelegateStats;
use App\Http\Controllers\Controller;
use Inertia\Inertia;
use Inertia\Response;

class DelegateController extends Controller
{
    /**
     * Show the admin overview of every registered delegate.
     */
    public function __invoke(): Response
    {
        return Inertia::render('admin/delegates', [
            'stats' => DelegateStats::current(),
        ]);
    }
}
