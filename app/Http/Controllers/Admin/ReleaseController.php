<?php

declare(strict_types=1);

namespace App\Http\Controllers\Admin;

use App\Actions\Releases\NotifyDelegatesOfRelease;
use App\Data\BlockRate;
use App\Data\MilestoneActivation;
use App\Data\ReleaseStats;
use App\Data\ReleaseStatusCounts;
use App\Data\ReleaseTableQuery;
use App\Enums\ReleaseFilter;
use App\Enums\ReleaseStatus;
use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\StoreReleaseRequest;
use App\Http\Resources\ReleaseResource;
use App\Models\Delegate;
use App\Models\Milestone;
use App\Models\Release;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Inertia\Inertia;
use Inertia\Response;

class ReleaseController extends Controller
{
    public function index(Request $request): Response
    {
        $table = ReleaseTableQuery::fromRequest($request);
        $status = ReleaseStatus::tryFrom($request->string('status')->toString());
        $filters = ReleaseFilter::fromValues($request->array('filters'));

        $query = Release::query()
            ->with('milestones')
            ->withConfirmedCount()
            ->when($status, fn (Builder $query, ReleaseStatus $status) => $query->withStatus($status))
            ->filteredBy($filters);

        return Inertia::render('admin/releases', [
            'releases' => ReleaseResource::collection($table->paginate($query)),
            'statusCounts' => ReleaseStatusCounts::current(),
            'perPageOptions' => ReleaseTableQuery::PER_PAGE_OPTIONS,
            'search' => $table->search,
            'status' => $status,
            'filters' => $filters,
            'stats' => ReleaseStats::current(),
            'verifiedDelegateCount' => Delegate::query()->claimed()->where('is_resigned', false)->count(),
            'availableMilestones' => $this->availableMilestones(),
        ]);
    }

    public function store(StoreReleaseRequest $request, NotifyDelegatesOfRelease $notifyDelegates): RedirectResponse
    {
        $release = DB::transaction(function () use ($request): Release {
            $release = Release::create([
                ...$request->safe()->except('milestone_heights'),
                'changelog' => $request->gitHubRelease()->changelog,
                'published_at' => now(),
            ]);

            $release->milestones()->attach($request->validated('milestone_heights'));

            return $release;
        });

        if ($release->notify_delegates) {
            $notifyDelegates->handle($release);
        }

        return to_route('admin.releases');
    }

    public function update(StoreReleaseRequest $request, Release $release): RedirectResponse
    {
        abort_if($release->published_at === null, 409);

        DB::transaction(function () use ($request, $release): void {
            $release->update([
                ...$request->safe()->except('milestone_heights'),
                'changelog' => $request->gitHubRelease()->changelog,
            ]);

            $release->milestones()->sync($request->validated('milestone_heights'));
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
            ->map(fn (int $height): array => MilestoneActivation::estimate($height, $blockRate)->toArray())
            ->all());
    }
}
