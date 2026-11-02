<?php

declare(strict_types=1);

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\StoreReleaseDraftRequest;
use App\Models\Release;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\DB;

class ReleaseDraftController extends Controller
{
    public function store(StoreReleaseDraftRequest $request): RedirectResponse
    {
        DB::transaction(function () use ($request): void {
            $release = Release::create($request->safe()->except('milestone_heights'));

            $release->milestones()->attach($request->validated('milestone_heights'));
        });

        return to_route('admin.releases');
    }

    public function update(StoreReleaseDraftRequest $request, Release $release): RedirectResponse
    {
        DB::transaction(function () use ($request, $release): void {
            $release->update([
                ...$request->safe()->except('milestone_heights'),
                'published_at' => null,
            ]);

            $release->milestones()->sync($request->validated('milestone_heights'));
        });

        return to_route('admin.releases');
    }
}
