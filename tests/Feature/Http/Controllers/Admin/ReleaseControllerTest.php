<?php

declare(strict_types=1);

use App\Models\Delegate;
use App\Models\User;
use Illuminate\Support\Facades\Cache;
use Inertia\Testing\AssertableInertia as Assert;

it('should redirect guests to the login page', function () {
    $this->get(route('admin.releases'))
        ->assertRedirect(route('login'));
});

it('should forbid users without admin access', function () {
    $this->actingAs(User::factory()->create())
        ->get(route('admin.releases'))
        ->assertForbidden();
});

it('should show admins the release stats for the active set without a release', function () {
    Cache::forever(Delegate::ACTIVE_COUNT_CACHE_KEY, 51);

    $this->actingAs(User::factory()->admin()->create())
        ->get(route('admin.releases'))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->component('admin/releases')
            ->where('stats', [
                'latestVersion' => null,
                'activeCount' => 51,
                'upgraded' => 0,
                'notUpgraded' => 51,
                'claimed' => 0,
                'nextActivation' => null,
            ]),
        );
});

it('should report an empty active set before delegates are synced', function () {
    $this->actingAs(User::factory()->admin()->create())
        ->get(route('admin.releases'))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->where('stats.activeCount', 0)
            ->where('stats.notUpgraded', 0),
        );
});
