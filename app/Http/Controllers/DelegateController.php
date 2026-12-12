<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use App\Data\ClaimChallenge;
use App\Data\DelegateStatusCounts;
use App\Data\DelegateTableQuery;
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
     * Show every registered delegate to a logged in user, narrowed down by
     * status and a search term, flagging the delegates the user has claimed.
     * Unknown statuses are ignored, since they only come from the query
     * string. A `claim` address opens the claim panel for that delegate,
     * and is dropped once it can no longer be claimed.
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

        $query = Delegate::query()
            ->withExists([
                'users',
                'users as is_claimed_by_user' => fn (Builder $query) => $query->whereKey($user->getKey()),
            ])
            ->when($status, fn (Builder $query, DelegateStatus $status) => $query->withStatus($status));

        return Inertia::render('delegates/index', [
            'statusCounts' => DelegateStatusCounts::current(),
            'delegates' => UserDelegateResource::collection($table->paginate($query)),
            'perPageOptions' => DelegateTableQuery::PER_PAGE_OPTIONS,
            'defaultPerPage' => DelegateTableQuery::DEFAULT_PER_PAGE,
            'direction' => $table->direction,
            'search' => $table->search,
            'status' => $status,
            'claim' => fn (): ?array => $claimDelegate === null ? null : [
                'delegate' => DelegateResource::make($claimDelegate)->resolve($request),
                'challenge' => ClaimChallenge::current($request->session(), $claimDelegate)->toArray(),
            ],
        ]);
    }

    /**
     * Find the delegate the user asked to claim, unless it resigned or the user already claimed it.
     */
    private function claimableDelegate(string $address, User $user): ?Delegate
    {
        if ($address === '') {
            return null;
        }

        return Delegate::query()
            ->withExists('users')
            ->where('address', $address)
            ->where('is_resigned', false)
            ->whereDoesntHave('users', fn (Builder $query) => $query->whereKey($user->getKey()))
            ->first();
    }
}
