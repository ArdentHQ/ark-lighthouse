<?php

declare(strict_types=1);

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\PublishReleaseRequest;
use App\Models\Release;
use Illuminate\Http\RedirectResponse;

class ReleasePublishController extends Controller
{
    public function __invoke(PublishReleaseRequest $request, Release $release): RedirectResponse
    {
        Release::query()
            ->whereKey($release->id)
            ->whereNull('published_at')
            ->update([
                'changelog' => $request->gitHubRelease()->changelog,
                'published_at' => now(),
            ]);

        return to_route('admin.releases');
    }
}
