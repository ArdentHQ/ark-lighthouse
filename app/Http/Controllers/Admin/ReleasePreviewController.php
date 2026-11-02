<?php

declare(strict_types=1);

namespace App\Http\Controllers\Admin;

use App\Actions\Releases\BuildReleasePreview;
use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\PreviewReleaseRequest;
use App\Models\Release;
use Illuminate\Http\JsonResponse;

class ReleasePreviewController extends Controller
{
    public function __invoke(PreviewReleaseRequest $request, BuildReleasePreview $buildPreview): JsonResponse
    {
        $release = new Release([
            ...$request->safe()->except('milestone_heights'),
            'changelog' => $request->gitHubRelease()->changelog,
        ]);

        return response()->json($buildPreview->handle($release, $request->validated('milestone_heights')));
    }
}
