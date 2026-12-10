<?php

declare(strict_types=1);

namespace App\Http\Controllers\Admin;

use App\Data\GitHubRelease;
use App\Http\Controllers\Controller;
use App\Rules\AllowedReleaseRepository;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\ValidationException;

class GitHubReleaseController extends Controller
{
    public function __invoke(Request $request): JsonResponse
    {
        /** @var array{github_url: string} $validated */
        $validated = $request->validate([
            'github_url' => ['required', 'url', 'max:255', 'regex:'.GitHubRelease::URL_PATTERN, new AllowedReleaseRepository],
        ]);

        $release = GitHubRelease::fromUrl($validated['github_url']);

        if ($release === null) {
            throw ValidationException::withMessages([
                'github_url' => __('This release could not be found on GitHub'),
            ]);
        }

        return response()->json([
            'version' => $release->version,
            'name' => $release->name,
        ]);
    }
}
