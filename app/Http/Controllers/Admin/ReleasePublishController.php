<?php

declare(strict_types=1);

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\PublishReleaseRequest;
use App\Models\Release;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\DB;

class ReleasePublishController extends Controller
{
    public function __invoke(PublishReleaseRequest $request, Release $release): RedirectResponse
    {
        DB::transaction(function () use ($request, $release): void {
            $published = Release::query()
                ->whereKey($release->id)
                ->whereNull('published_at')
                ->update([
                    ...$request->safe()->except('milestone_heights'),
                    'changelog' => $request->gitHubRelease()->changelog,
                    'published_at' => now(),
                ]);

            if ($published > 0) {
                $release->milestones()->sync($request->validated('milestone_heights'));
            }
        });

        return to_route('admin.releases');
    }
}
