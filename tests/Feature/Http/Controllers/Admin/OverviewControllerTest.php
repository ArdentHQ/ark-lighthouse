<?php

declare(strict_types=1);

use App\Models\Delegate;
use App\Models\User;
use Illuminate\Support\Facades\Cache;
use Inertia\Testing\AssertableInertia as Assert;

it('should redirect guests to the login page', function () {
    $this->get(route('admin.overview'))
        ->assertRedirect(route('login'));
});

it('should forbid users without admin access', function () {
    $this->actingAs(User::factory()->create())
        ->get(route('admin.overview'))
        ->assertForbidden();
});

it('should show admins the adoption overview', function () {
    $this->actingAs(User::factory()->admin()->create())
        ->get(route('admin.overview'))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page->component('admin/overview'));
});

it('should report the active set as unconfirmed and unclaimed', function () {
    Cache::forever(Delegate::ACTIVE_COUNT_CACHE_KEY, 51);

    $this->actingAs(User::factory()->admin()->create())
        ->get(route('admin.overview'))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->where('activeSet', [
                'activeTotal' => 51,
                'confirmed' => 0,
                'majorityThreshold' => 26,
                'aboveMajority' => 0,
                'notConfirmed' => 51,
                'unclaimed' => 51,
            ])
            ->where('observedVersions', [
                'version' => null,
                'observed' => 0,
                'confirmedNotObserved' => 0,
                'observedNotConfirmed' => 0,
                'versionUnavailable' => 0,
            ]),
        );
});

it('should report an empty active set before the active delegate count is synced', function () {
    $this->actingAs(User::factory()->admin()->create())
        ->get(route('admin.overview'))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->where('activeSet.activeTotal', 0)
            ->where('activeSet.majorityThreshold', 0)
            ->where('activeSet.notConfirmed', 0)
            ->where('activeSet.unclaimed', 0),
        );
});
