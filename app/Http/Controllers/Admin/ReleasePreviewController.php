<?php

declare(strict_types=1);

namespace App\Http\Controllers\Admin;

use App\Data\BlockRate;
use App\Data\MilestoneActivation;
use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\PreviewReleaseRequest;
use App\Mail\ReleasePublished;
use App\Models\Delegate;
use App\Models\Release;
use Illuminate\Http\JsonResponse;
use Illuminate\Support\Str;

class ReleasePreviewController extends Controller
{
    private const int SAMPLE_DELEGATES = 3;

    public function __invoke(PreviewReleaseRequest $request): JsonResponse
    {
        $release = new Release([
            ...$request->safe()->except('milestone_heights'),
            'changelog' => $request->gitHubRelease()->changelog,
        ]);

        $activation = $this->nearestActivation(array_map(intval(...), $request->validated('milestone_heights')));

        /** The admin previewing has no delegates of their own, so the top of the active set stands in. */
        $delegates = Delegate::query()->active()->orderBy('rank')->limit(self::SAMPLE_DELEGATES)->get();

        return response()->json([
            'notes' => $this->markdown($release->notes),
            'changelog' => $this->markdown($release->changelog),
            'activation' => $activation?->toArray(),
            'delegates' => $delegates->map(fn (Delegate $delegate): array => [
                'username' => $delegate->username,
                'rank' => $delegate->rank,
            ]),
            'email' => new ReleasePublished($release, $delegates, $activation, route('dashboard'))->render(),
        ]);
    }

    /**
     * @param  array<int>  $heights
     */
    private function nearestActivation(array $heights): ?MilestoneActivation
    {
        $blockRate = BlockRate::current();

        if ($heights === [] || $blockRate === null) {
            return null;
        }

        return MilestoneActivation::estimate(min($heights), $blockRate);
    }

    private function markdown(string $markdown): string
    {
        return Str::markdown($markdown, ['html_input' => 'strip', 'allow_unsafe_links' => false]);
    }
}
