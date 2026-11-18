<?php

declare(strict_types=1);

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Jobs\SyncMilestones;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Http\Client\RequestException;
use Illuminate\Http\RedirectResponse;
use Inertia\Inertia;
use UnexpectedValueException;

class MilestoneSyncController extends Controller
{
    public function __invoke(): RedirectResponse
    {
        try {
            SyncMilestones::dispatchSync();
        } catch (ConnectionException|RequestException|UnexpectedValueException $exception) {
            report($exception);

            Inertia::flash('toast', [
                'type' => 'error',
                'title' => __('Milestones not refreshed'),
                'message' => __('The network milestones could not be loaded. Try again in a moment.'),
            ]);

            return back();
        }

        Inertia::flash('toast', [
            'type' => 'success',
            'title' => __('Milestones refreshed'),
            'message' => __('The latest network milestones were loaded.'),
        ]);

        return back();
    }
}
