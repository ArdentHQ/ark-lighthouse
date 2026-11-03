<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use App\Data\ClaimChallenge;
use App\Data\DelegateStatusCounts;
use App\Data\DelegateTableQuery;
use App\Enums\DelegateFilter;
use App\Enums\DelegateStatus;
use App\Http\Resources\DelegateResource;
use App\Http\Resources\UserDelegateResource;
use App\Models\Delegate;
use App\Models\User;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class DelegateController extends Controller
{
    /**
     * The quick filters available to users. Release confirmations are an
     * admin concern, so the not confirmed filter is left out.
     *
     * @var list<DelegateFilter>
     */
    private const array FILTERS = [DelegateFilter::Standby, DelegateFilter::Unclaimed];

    /**
     * Show every registered delegate to a logged in user, narrowed down by
     * status, quick filters, and a search term, flagging the delegates the
     * user has claimed. Unknown statuses or filters are ignored, since they
     * only come from the query string. A `claim` username opens the claim
     * panel for that delegate, and is dropped once it can no longer be claimed.
     */
    public function __invoke(Request $request): Response|RedirectResponse
    {
        /** @var User $user */
        $user = $request->user();
        $claimDelegate = $this->claimableDelegate($request->string('claim')->toString(), $user);

        if ($request->filled('claim') && $claimDelegate === null) {
            return to_route('delegates.index', $request->except('claim'));
        }

        $table = DelegateTableQuery::fromRequest($request);
        $status = DelegateStatus::tryFrom($request->string('status')->toString());
        $filters = array_values(array_filter(
            DelegateFilter::fromValues($request->array('filters')),
            fn (DelegateFilter $filter): bool => in_array($filter, self::FILTERS, true),
        ));

        $query = Delegate::query()
            ->withExists([
                'users',
                'users as is_claimed_by_user' => fn (Builder $query) => $query->whereKey($user->getKey()),
            ])
            ->when($status, fn (Builder $query, DelegateStatus $status) => $query->withStatus($status))
            ->filteredBy($filters);

        return Inertia::render('delegates/index', [
            'statusCounts' => DelegateStatusCounts::current(),
            'delegates' => UserDelegateResource::collection($table->paginate($query)),
            'perPageOptions' => DelegateTableQuery::PER_PAGE_OPTIONS,
            'direction' => $table->direction,
            'search' => $table->search,
            'status' => $status,
            'filters' => $filters,
            'claim' => fn (): ?array => $claimDelegate === null ? null : [
                'delegate' => DelegateResource::make($claimDelegate)->resolve($request),
                'challenge' => ClaimChallenge::current($request->session(), $claimDelegate)->toArray(),
            ],
        ]);
    }

    /**
     * Find the delegate the user asked to claim, unless it resigned or the user already claimed it.
     */
    private function claimableDelegate(string $username, User $user): ?Delegate
    {
        if ($username === '') {
            return null;
        }

        return Delegate::query()
            ->withExists('users')
            ->where('username', $username)
            ->where('is_resigned', false)
            ->whereDoesntHave('users', fn (Builder $query) => $query->whereKey($user->getKey()))
            ->first();
    }
}
