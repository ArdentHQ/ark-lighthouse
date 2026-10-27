<?php

declare(strict_types=1);

namespace App\Http\Controllers\Admin;

use App\Data\BlockRate;
use App\Data\ReleaseStats;
use App\Enums\ReleaseStatus;
use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\StoreReleaseRequest;
use App\Models\Milestone;
use App\Models\Release;
use Illuminate\Http\RedirectResponse;
use Inertia\Inertia;
use Inertia\Response;

class ReleaseController extends Controller
{
    public function index(): Response
    {
        return Inertia::render('admin/releases', [
            'stats' => ReleaseStats::current(),
            'verifiedDelegateCount' => 0,
            'availableMilestones' => $this->availableMilestones(),
        ]);
    }

    public function store(StoreReleaseRequest $request): RedirectResponse
    {
        Release::create([
            ...$request->validated(),
            'changelog' => $request->gitHubRelease()->changelog,
            'status' => ReleaseStatus::Published,
            'published_at' => now(),
        ]);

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
