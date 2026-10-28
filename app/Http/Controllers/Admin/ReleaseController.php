<?php

declare(strict_types=1);

namespace App\Http\Controllers\Admin;

use App\Data\BlockRate;
use App\Data\ReleaseStats;
use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\StoreReleaseRequest;
use App\Models\Delegate;
use App\Models\Milestone;
use App\Models\Release;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\DB;
use Inertia\Inertia;
use Inertia\Response;

class ReleaseController extends Controller
{
    public function index(): Response
    {
        return Inertia::render('admin/releases', [
            'stats' => ReleaseStats::current(),
            'verifiedDelegateCount' => Delegate::query()->claimed()->where('is_resigned', false)->count(),
            'availableMilestones' => $this->availableMilestones(),
        ]);
    }

    public function store(StoreReleaseRequest $request): RedirectResponse
    {
        DB::transaction(function () use ($request): void {
            $release = Release::create([
                ...$request->safe()->except('milestone_heights'),
                'changelog' => $request->gitHubRelease()->changelog,
                'published_at' => now(),
            ]);

            $release->milestones()->attach($request->validated('milestone_heights'));
        });

        return to_route('admin.releases');
    }

    /**
     * @return list<array{height: int, activatesAt: string}>
     */
    private function availableMilestones(): array
    {
        $blockRate = BlockRate::current();

        if ($blockRate === null) {
            return [];
        }

        return array_values(Milestone::query()
            ->availableAbove($blockRate->height)
            ->pluck('height')
            ->map(fn (int $height): array => [
                'height' => $height,
                'activatesAt' => $blockRate->estimateTimeOfHeight($height)->toIso8601String(),
            ])
            ->all());
    }
}
