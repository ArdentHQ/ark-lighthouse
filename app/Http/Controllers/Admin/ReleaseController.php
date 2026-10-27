<?php

declare(strict_types=1);

namespace App\Http\Controllers\Admin;

use App\Data\ReleaseStats;
use App\Enums\ReleaseStatus;
use App\Enums\UserRole;
use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\StoreReleaseRequest;
use App\Models\Release;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Inertia\Inertia;
use Inertia\Response;

class ReleaseController extends Controller
{
    public function index(): Response
    {
        return Inertia::render('admin/releases', [
            'stats' => ReleaseStats::current(),
            'verifiedDelegateCount' => User::query()
                ->where('role', UserRole::User)
                ->whereNotNull('email_verified_at')
                ->count(),
        ]);
    }

    public function store(StoreReleaseRequest $request): RedirectResponse
    {
        Release::create([
            ...$request->validated(),
            'status' => ReleaseStatus::Published,
            'published_at' => now(),
        ]);

        return to_route('admin.releases');
    }
}
