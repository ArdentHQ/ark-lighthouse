<?php

declare(strict_types=1);

use App\Models\Delegate;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Sequence;
use Illuminate\Support\Facades\Cache;
use Inertia\Testing\AssertableInertia as Assert;

beforeEach(function () {
    $this->admin = User::factory()->admin()->create();
});

/**
 * Seed one delegate per status and claim combination, with an active set of two.
 */
function seedAdminDelegates(): void
{
    Cache::forever(Delegate::ACTIVE_COUNT_CACHE_KEY, 2);

    Delegate::factory()->claimed()->notified()->create(['username' => 'active_claimed', 'rank' => 1]);
    Delegate::factory()->create(['username' => 'active_unclaimed', 'rank' => 2]);
    Delegate::factory()->claimed()->create(['username' => 'standby_claimed', 'rank' => 3]);
    Delegate::factory()->create(['username' => 'standby_unranked', 'rank' => null]);
    Delegate::factory()->resigned()->create(['username' => 'resigned']);
}

it('should redirect guests to the login page', function () {
    $this->get(route('admin.delegates'))
        ->assertRedirect(route('login'));
});

it('should forbid users without admin access', function () {
    $this->actingAs(User::factory()->create())
        ->get(route('admin.delegates'))
        ->assertForbidden();
});

it('should show admins the delegate stats with claimed delegates pending confirmation', function () {
    Delegate::factory()->count(2)->create();
    Delegate::factory()->claimed()->create();
    Delegate::factory()->resigned()->create();

    $this->actingAs($this->admin)
        ->get(route('admin.delegates'))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->component('admin/delegates')
            ->where('stats', [
                'total' => 4,
                'claimed' => 1,
                'pendingConfirmation' => 1,
                'unclaimed' => 3,
            ]),
        );
});

it('should count the delegates in each status', function () {
    seedAdminDelegates();

    $this->actingAs($this->admin)
        ->get(route('admin.delegates'))
        ->assertInertia(fn (Assert $page) => $page
            ->where('statusCounts', [
                'all' => 5,
                'active' => 2,
                'standby' => 2,
                'resigned' => 1,
            ]),
        );
});

it('should list every delegate ranked with unranked delegates last by default', function () {
    seedAdminDelegates();

    $this->actingAs($this->admin)
        ->get(route('admin.delegates'))
        ->assertInertia(fn (Assert $page) => $page
            ->where('delegates.data.0.username', 'active_claimed')
            ->where('delegates.data.3.username', 'resigned')
            ->where('delegates.data.4.username', 'standby_unranked')
            ->where('delegates.meta.total', 5)
            ->where('perPageOptions', [10, 25, 50])
            ->where('direction', 'asc')
            ->where('search', '')
            ->where('status', null)
            ->where('filters', []),
        );
});

it('should expose the claim and notification details needed by the table', function () {
    seedAdminDelegates();

    $this->actingAs($this->admin)
        ->get(route('admin.delegates'))
        ->assertInertia(fn (Assert $page) => $page
            ->where('delegates.data.0.is_claimed', true)
            ->where('delegates.data.0.is_notified', true)
            ->where('delegates.data.1.is_claimed', false)
            ->where('delegates.data.1.is_notified', false),
        );
});

it('should only list delegates with the requested status', function (string $status, array $usernames) {
    seedAdminDelegates();

    $this->actingAs($this->admin)
        ->get(route('admin.delegates', ['status' => $status]))
        ->assertInertia(fn (Assert $page) => $page
            ->where('status', $status)
            ->where('delegates.data', fn ($delegates) => collect($delegates)->pluck('username')->all() === $usernames),
        );
})->with([
    'active' => ['active', ['active_claimed', 'active_unclaimed']],
    'standby' => ['standby', ['standby_claimed', 'standby_unranked']],
    'resigned' => ['resigned', ['resigned']],
]);

it('should list every delegate for an unknown status', function () {
    seedAdminDelegates();

    $this->actingAs($this->admin)
        ->get(route('admin.delegates', ['status' => 'unknown']))
        ->assertInertia(fn (Assert $page) => $page
            ->where('status', null)
            ->where('delegates.meta.total', 5),
        );
});

it('should only list delegates matching the quick filter', function (string $filter, array $usernames) {
    seedAdminDelegates();

    $this->actingAs($this->admin)
        ->get(route('admin.delegates', ['filters' => [$filter]]))
        ->assertInertia(fn (Assert $page) => $page
            ->where('filters', [$filter])
            ->where('delegates.data', fn ($delegates) => collect($delegates)->pluck('username')->all() === $usernames),
        );
})->with([
    'standby' => ['standby', ['standby_claimed', 'standby_unranked']],
    'not confirmed' => ['not_confirmed', ['active_claimed', 'standby_claimed']],
    'unclaimed' => ['unclaimed', ['active_unclaimed', 'resigned', 'standby_unranked']],
]);

it('should list delegates matching any of the quick filters', function () {
    seedAdminDelegates();

    $this->actingAs($this->admin)
        ->get(route('admin.delegates', ['filters' => ['standby', 'unclaimed']]))
        ->assertInertia(fn (Assert $page) => $page
            ->where('delegates.data', fn ($delegates) => collect($delegates)->pluck('username')->all() === [
                'active_unclaimed',
                'standby_claimed',
                'resigned',
                'standby_unranked',
            ]),
        );
});

it('should only list delegates with the requested status that match the quick filters', function () {
    seedAdminDelegates();

    $this->actingAs($this->admin)
        ->get(route('admin.delegates', ['status' => 'active', 'filters' => ['standby', 'unclaimed']]))
        ->assertInertia(fn (Assert $page) => $page
            ->where('delegates.data', fn ($delegates) => collect($delegates)->pluck('username')->all() === ['active_unclaimed']),
        );
});

it('should ignore unknown and repeated quick filters', function () {
    seedAdminDelegates();

    $this->actingAs($this->admin)
        ->get(route('admin.delegates', ['filters' => ['unknown', 'unclaimed', 'unclaimed', ['nested']]]))
        ->assertInertia(fn (Assert $page) => $page
            ->where('filters', ['unclaimed'])
            ->where('delegates.meta.total', 3),
        );
});

it('should find delegates by search within the selected status', function () {
    seedAdminDelegates();

    $this->actingAs($this->admin)
        ->get(route('admin.delegates', ['status' => 'standby', 'search' => 'CLAIMED']))
        ->assertInertia(fn (Assert $page) => $page
            ->where('search', 'CLAIMED')
            ->where('delegates.data', fn ($delegates) => collect($delegates)->pluck('username')->all() === ['standby_claimed']),
        );
});

it('should keep the status, filters, and search in the pagination links', function () {
    Delegate::factory()
        ->count(12)
        ->sequence(fn (Sequence $sequence) => ['username' => "a_{$sequence->index}"])
        ->create(['rank' => null]);

    $query = ['per_page' => 10, 'direction' => 'desc', 'status' => 'standby', 'filters' => ['unclaimed'], 'search' => 'a_'];

    $this->actingAs($this->admin)
        ->get(route('admin.delegates', $query))
        ->assertInertia(fn (Assert $page) => $page
            ->where('delegates.links.next', route('admin.delegates', [...$query, 'page' => 2])),
        );
});
