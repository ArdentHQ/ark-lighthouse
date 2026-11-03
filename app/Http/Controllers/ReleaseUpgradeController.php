<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use App\Http\Requests\ReleaseUpgradeRequest;
use App\Models\Delegate;
use App\Models\DelegateUpgrade;
use App\Models\Release;
use Illuminate\Http\RedirectResponse;

class ReleaseUpgradeController extends Controller
{
    /**
     * Confirm that the user's delegates upgraded to the release. Earlier
     * confirmations are kept, so the date of each upgrade stays on record.
     */
    public function store(ReleaseUpgradeRequest $request, Release $release): RedirectResponse
    {
        $request->delegates()->each(
            fn (Delegate $delegate): DelegateUpgrade => $delegate->upgrades()->firstOrCreate(['release_id' => $release->id]),
        );

        return back();
    }

    /**
     * Remove the confirmations the user's delegates made by mistake.
     */
    public function destroy(ReleaseUpgradeRequest $request, Release $release): RedirectResponse
    {
        DelegateUpgrade::query()
            ->whereBelongsTo($release)
            ->whereIn('delegate_id', $request->delegates()->modelKeys())
            ->delete();

        return back();
    }
}
