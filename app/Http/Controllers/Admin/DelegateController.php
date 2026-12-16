<?php

declare(strict_types=1);

namespace App\Http\Controllers\Admin;

use App\Data\DelegateStats;
use App\Data\DelegateStatusCounts;
use App\Data\DelegateTableQuery;
use App\Enums\DelegateFilter;
use App\Enums\DelegateStatus;
use App\Http\Controllers\Controller;
use App\Http\Resources\AdminDelegateResource;
use App\Models\Delegate;
use App\Models\Release;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class DelegateController extends Controller
{
    /**
     * Show the admin overview of every registered delegate, narrowed down by
     * status, filters, delegates to notify, and a search term. Unknown
     * statuses or filters are ignored, since they only come from the query
     * string.
     */
    public function __invoke(Request $request): Response
    {
        $table = DelegateTableQuery::fromRequest($request);
        $status = DelegateStatus::tryFrom($request->string('status')->toString());
        $filters = DelegateFilter::fromValues($request->array('filters'));
        $toNotify = $request->boolean('to_notify');

        $query = Delegate::query()
            ->with('users')
            ->withNotificationSummary($release = Release::latestPublished())
            ->withConfirmationSummary($release)
            ->when($status, fn (Builder $query, DelegateStatus $status) => $query->withStatus($status))
            ->filteredBy($filters)
            ->when($toNotify, fn (Builder $query) => $query->toNotify());

        return Inertia::render('admin/delegates', [
            'stats' => DelegateStats::current(),
            'statusCounts' => DelegateStatusCounts::current(),
            'delegates' => AdminDelegateResource::collection($table->paginate($query)),
            'perPageOptions' => DelegateTableQuery::PER_PAGE_OPTIONS,
            'defaultPerPage' => DelegateTableQuery::DEFAULT_PER_PAGE,
            'direction' => $table->direction,
            'search' => $table->search,
            'status' => $status,
            'filters' => $filters,
            'toNotify' => $toNotify,
            'targetVersion' => Release::latestPublishedVersion(),
        ]);
    }
}
