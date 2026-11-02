<?php

declare(strict_types=1);

namespace App\Http\Controllers\Admin;

use App\Actions\Releases\BuildReleasePreview;
use App\Http\Controllers\Controller;
use App\Models\Release;
use Illuminate\Http\JsonResponse;

class ReleaseDelegateViewController extends Controller
{
    public function __invoke(Release $release, BuildReleasePreview $buildPreview): JsonResponse
    {
        abort_if($release->published_at === null, 404);

        return response()->json([
            'release' => [
                'version' => $release->version,
                'title' => $release->title,
                'type' => $release->type->value,
                'githubUrl' => $release->github_url,
            ],
            'preview' => $buildPreview->handle($release, array_values($release->milestones->pluck('height')->all())),
        ]);
    }
}
