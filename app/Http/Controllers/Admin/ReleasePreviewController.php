<?php

declare(strict_types=1);

namespace App\Http\Controllers\Admin;

use App\Data\ReleasePreview;
use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\PreviewReleaseRequest;
use App\Models\Release;
use Illuminate\Http\JsonResponse;

class ReleasePreviewController extends Controller
{
    public function __invoke(PreviewReleaseRequest $request): JsonResponse
    {
        $release = new Release([
            ...$request->safe()->except('milestone_heights'),
            'changelog' => $request->gitHubRelease()->changelog,
        ]);

        return response()->json(new ReleasePreview($release, $request->validated('milestone_heights'))->toArray());
    }
}
