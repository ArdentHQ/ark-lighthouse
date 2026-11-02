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

class ReleasePreviewController extends Controller
{
    private const int SAMPLE_DELEGATES = 3;

    public function __invoke(PreviewReleaseRequest $request): JsonResponse
    {
        $release = new Release([
            ...$request->safe()->except('milestone_heights'),
            'changelog' => $request->gitHubRelease()->changelog,
        ]);

        $milestoneHeights = $request->validated('milestone_heights');
        $activation = $this->nearestActivation($milestoneHeights);

        /** The admin previewing has no delegates of their own, so the top of the active set stands in. */
        $delegates = Delegate::query()->active()->orderBy('rank')->limit(self::SAMPLE_DELEGATES)->get();

        return response()->json([
            'notes' => $release->notesHtml(),
            'changelog' => $release->changelogHtml(),
            'activation' => $activation?->toArray(),
            'isActivationUnavailable' => $milestoneHeights !== [] && $activation === null,
            'delegates' => $delegates->map(fn (Delegate $delegate): array => [
                'username' => $delegate->username,
                'rank' => $delegate->rank,
                'isUpdated' => false,
            ]),
            'email' => new ReleasePublished($release, $delegates, $activation, route('dashboard'))->render(),
        ]);
    }

    /**
     * @param  list<int>  $heights
     */
    private function nearestActivation(array $heights): ?MilestoneActivation
    {
        $blockRate = BlockRate::current();

        if ($heights === [] || $blockRate === null) {
            return null;
        }

        return MilestoneActivation::estimate(min($heights), $blockRate);
    }
}
