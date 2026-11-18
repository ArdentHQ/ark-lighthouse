<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use App\Data\ConfirmedUpgrade;
use App\Data\DashboardEarlierReleases;
use App\Data\DashboardMilestones;
use App\Data\DashboardNews;
use App\Data\PendingUpgrade;
use App\Enums\UserPermission;
use App\Http\Resources\ClaimedDelegateResource;
use App\Models\Release;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class DashboardController extends Controller
{
    /**
     * Show the user dashboard, or the adoption overview for admins since they
     * claim no delegates. Users without a claimed delegate are sent to the
     * delegate list to claim one first.
     */
    public function __invoke(Request $request): Response|RedirectResponse
    {
        /** @var User $user */
        $user = $request->user();

        if ($user->hasPermission(UserPermission::AccessAdmin)) {
            return to_route('admin.overview');
        }

        if ($user->delegates()->doesntExist()) {
            return to_route('delegates.index');
        }

        $upgrade = PendingUpgrade::forUser($user);

        return Inertia::render('dashboard', [
            'upgrade' => $upgrade,
            'confirmedUpgrade' => $upgrade === null ? ConfirmedUpgrade::forUser($user) : null,
            'delegates' => ClaimedDelegateResource::collection($user->delegates()
                ->select('delegates.*')
                ->withConfirmedVersion()
                ->orderByRaw('rank is null')
                ->orderBy('rank')
                ->orderByName()
                ->get())->resolve($request),
            'latestVersion' => Release::latestPublishedVersion(),
            'milestones' => DashboardMilestones::toArray(),
            'earlierReleases' => DashboardEarlierReleases::toArray(includeLatest: $upgrade === null),
            'news' => DashboardNews::toArray($request),
        ]);
    }
}
