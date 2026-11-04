<?php

declare(strict_types=1);

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\PublishReleaseRequest;
use App\Jobs\NotifyDelegatesOfRelease;
use App\Models\Release;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\DB;

class ReleasePublishController extends Controller
{
    public function __invoke(PublishReleaseRequest $request, Release $release): RedirectResponse
    {
        $isPublished = DB::transaction(function () use ($request, $release): bool {
            $published = Release::query()
                ->whereKey($release->id)
                ->whereNull('published_at')
                ->update([
                    ...$request->safe()->except('milestone_heights'),
                    'changelog' => $request->gitHubRelease()->changelog,
                    'published_at' => now(),
                ]);

            if ($published === 0) {
                return false;
            }

            $release->milestones()->sync($request->validated('milestone_heights'));

            return true;
        });

        if ($isPublished && $release->refresh()->notify_delegates) {
            NotifyDelegatesOfRelease::dispatch($release);
        }

        return to_route('admin.releases');
    }
}
