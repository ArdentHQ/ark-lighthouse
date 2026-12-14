<?php

declare(strict_types=1);

use App\Models\Delegate;
use App\Models\DelegateUpgrade;
use App\Models\Release;
use App\Models\ReleaseNotification;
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
    Release::factory()->published()->create();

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
    Release::factory()->published()->create();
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
            ->where('perPageOptions', [10, 25, 51])
            ->where('defaultPerPage', 51)
            ->where('direction', 'asc')
            ->where('search', '')
            ->where('status', null)
            ->where('filters', [])
            ->where('toNotify', false),
        );
});

it('should expose the claim and notification details needed by the table', function () {
    seedAdminDelegates();

    $this->actingAs($this->admin)
        ->get(route('admin.delegates'))
        ->assertInertia(fn (Assert $page) => $page
            ->where('delegates.data.0.is_claimed', true)
            ->where('delegates.data.0.is_notified', true)
            ->where('delegates.data.0.emails_sent', 1)
            ->where('delegates.data.1.is_claimed', false)
            ->where('delegates.data.1.is_notified', false)
            ->where('delegates.data.1.emails_sent', 0),
        );
});

it('should only count emails about the latest published release as notified', function () {
    Cache::forever(Delegate::ACTIVE_COUNT_CACHE_KEY, 1);
    $previous = Release::factory()->published()->create(['published_at' => now()->subMonth()]);
    Release::factory()->published()->create();
    Delegate::factory()->claimed()->notified($previous)->create(['rank' => 1]);

    $this->actingAs($this->admin)
        ->get(route('admin.delegates'))
        ->assertInertia(fn (Assert $page) => $page
            ->where('delegates.data.0.is_notified', false)
            ->where('delegates.data.0.emails_sent', 0)
            ->whereNot('delegates.data.0.last_contacted', null),
        );
});

it('should not count emails to an account that no longer owns the delegate', function () {
    Cache::forever(Delegate::ACTIVE_COUNT_CACHE_KEY, 1);
    Release::factory()->published()->create();
    $delegate = Delegate::factory()->claimed()->notified()->create(['rank' => 1]);
    $delegate->users()->sync([User::factory()->create()->id]);

    $this->actingAs($this->admin)
        ->get(route('admin.delegates'))
        ->assertInertia(fn (Assert $page) => $page
            ->where('delegates.data.0.is_notified', false)
            ->where('delegates.data.0.last_contacted', null),
        );
});

it('should expose the contact and activity details needed by the delegate panel', function () {
    $this->freezeTime();
    Cache::forever(Delegate::ACTIVE_COUNT_CACHE_KEY, 2);

    $owner = User::factory()->create([
        'email' => 'owner@example.com',
        'last_login_at' => now()->subDays(3),
    ]);
    $delegate = Delegate::factory()->claimed($owner)->observedOn('3.13.0')->create(['rank' => 1]);
    ReleaseNotification::factory()->for($delegate)->create(['created_at' => now()->subDays(5)]);
    ReleaseNotification::factory()->for($delegate)->create(['created_at' => now()->subDays(2)]);
    Delegate::factory()->create(['rank' => 2]);

    $this->actingAs($this->admin)
        ->get(route('admin.delegates'))
        ->assertInertia(fn (Assert $page) => $page
            ->where('delegates.data.0.email', 'owner@example.com')
            ->where('delegates.data.0.last_seen', '3 days ago')
            ->where('delegates.data.0.last_contacted', '2 days ago')
            ->where('delegates.data.0.observed_version', '3.13.0')
            ->where('delegates.data.1.email', null)
            ->where('delegates.data.1.last_seen', null)
            ->where('delegates.data.1.last_contacted', null)
            ->where('delegates.data.1.observed_version', null),
        );
});

it('should expose whether claimed delegates confirmed the latest release', function () {
    $this->freezeTime();
    Cache::forever(Delegate::ACTIVE_COUNT_CACHE_KEY, 3);
    $previous = Release::factory()->published()->create(['version' => '3.13.0', 'published_at' => now()->subMonth()]);
    $latest = Release::factory()->published()->create(['version' => '3.14.0']);

    $confirmed = Delegate::factory()->claimed()->create(['rank' => 1]);
    DelegateUpgrade::factory()->for($previous)->create(['delegate_id' => $confirmed->id, 'created_at' => now()->subWeek()]);
    DelegateUpgrade::factory()->for($latest)->create(['delegate_id' => $confirmed->id, 'created_at' => now()->subDay()]);
    Delegate::factory()->claimed()->create(['rank' => 2])->upgrades()->create(['release_id' => $previous->id]);
    Delegate::factory()->create(['rank' => 3])->upgrades()->create(['release_id' => $latest->id]);

    $this->actingAs($this->admin)
        ->get(route('admin.delegates'))
        ->assertInertia(fn (Assert $page) => $page
            ->where('delegates.data.0.is_confirmed', true)
            ->where('delegates.data.0.confirmed_version', '3.14.0')
            ->where('delegates.data.0.confirmed_at', now()->subDay()->toIso8601String())
            ->where('delegates.data.1.is_confirmed', false)
            ->where('delegates.data.1.confirmed_version', '3.13.0')
            ->where('delegates.data.2.is_confirmed', false)
            ->where('delegates.data.2.confirmed_version', null)
            ->where('delegates.data.2.confirmed_at', null),
        );
});

it('should not show delegates as confirmed before a release is published', function () {
    Delegate::factory()->claimed()->create()->upgrades()->create([
        'release_id' => Release::factory()->create()->id,
    ]);

    $this->actingAs($this->admin)
        ->get(route('admin.delegates'))
        ->assertInertia(fn (Assert $page) => $page
            ->where('delegates.data.0.is_confirmed', false)
            ->where('delegates.data.0.confirmed_version', null)
            ->where('delegates.data.0.confirmed_at', null),
        );
});

it('should contact the account that claimed the delegate first', function () {
    $delegate = Delegate::factory()->create();
    $delegate->users()->attach(User::factory()->create(['email' => 'second@example.com']), ['created_at' => now()]);
    $delegate->users()->attach(User::factory()->create(['email' => 'first@example.com']), ['created_at' => now()->subDay()]);

    $this->actingAs($this->admin)
        ->get(route('admin.delegates'))
        ->assertInertia(fn (Assert $page) => $page
            ->where('delegates.data.0.email', 'first@example.com'),
        );
});

it('should not show when a claimed delegate was last seen before its owner logs in', function () {
    Delegate::factory()->claimed()->create();

    $this->actingAs($this->admin)
        ->get(route('admin.delegates'))
        ->assertInertia(fn (Assert $page) => $page
            ->where('delegates.data.0.is_claimed', true)
            ->where('delegates.data.0.last_seen', null),
        );
});

it('should target the latest published release version', function () {
    Release::factory()->published()->create(['version' => '3.6.1', 'published_at' => now()->subWeek()]);
    Release::factory()->published()->create(['version' => '3.6.2', 'published_at' => now()->subDay()]);
    Release::factory()->create(['version' => '3.7.0']);

    $this->actingAs($this->admin)
        ->get(route('admin.delegates'))
        ->assertInertia(fn (Assert $page) => $page->where('targetVersion', '3.6.2'));
});

it('should have no target version before a release is published', function () {
    Release::factory()->create(['version' => '3.6.2']);

    $this->actingAs($this->admin)
        ->get(route('admin.delegates'))
        ->assertInertia(fn (Assert $page) => $page->where('targetVersion', null));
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

it('should only list delegates matching the filter', function (string $filter, array $usernames) {
    seedAdminDelegates();

    $this->actingAs($this->admin)
        ->get(route('admin.delegates', ['filters' => [$filter]]))
        ->assertInertia(fn (Assert $page) => $page
            ->where('filters', [$filter])
            ->where('delegates.data', fn ($delegates) => collect($delegates)->pluck('username')->all() === $usernames),
        );
})->with([
    'claimed' => ['claimed', ['active_claimed', 'standby_claimed']],
    'unclaimed' => ['unclaimed', ['active_unclaimed', 'resigned', 'standby_unranked']],
    'confirmed' => ['confirmed', []],
    'not confirmed' => ['not_confirmed', ['active_claimed', 'standby_claimed']],
    'active' => ['active', ['active_claimed', 'active_unclaimed']],
    'standby' => ['standby', ['standby_claimed', 'standby_unranked']],
    'resigned' => ['resigned', ['resigned']],
]);

it('should split claimed delegates by whether they confirmed the latest release', function (string $filter, array $usernames) {
    seedAdminDelegates();
    $release = Release::latestPublished();
    Delegate::query()->where('username', 'active_claimed')->sole()->upgrades()->create(['release_id' => $release?->id]);
    Delegate::query()->where('username', 'active_unclaimed')->sole()->upgrades()->create(['release_id' => $release?->id]);

    $this->actingAs($this->admin)
        ->get(route('admin.delegates', ['filters' => [$filter]]))
        ->assertInertia(fn (Assert $page) => $page
            ->where('delegates.data', fn ($delegates) => collect($delegates)->pluck('username')->all() === $usernames),
        );
})->with([
    'confirmed' => ['confirmed', ['active_claimed']],
    'not confirmed' => ['not_confirmed', ['standby_claimed']],
]);

it('should not list any delegate by confirmation without a published release', function (string $filter) {
    Delegate::factory()->claimed()->create();

    $this->actingAs($this->admin)
        ->get(route('admin.delegates', ['filters' => [$filter]]))
        ->assertInertia(fn (Assert $page) => $page->where('delegates.meta.total', 0));
})->with(['confirmed', 'not_confirmed']);

it('should list delegates matching any of the filters within the same group', function () {
    seedAdminDelegates();

    $this->actingAs($this->admin)
        ->get(route('admin.delegates', ['filters' => ['active', 'resigned']]))
        ->assertInertia(fn (Assert $page) => $page
            ->where('delegates.data', fn ($delegates) => collect($delegates)->pluck('username')->all() === [
                'active_claimed',
                'active_unclaimed',
                'resigned',
            ]),
        );
});

it('should only list delegates matching every group of filters', function () {
    seedAdminDelegates();

    $this->actingAs($this->admin)
        ->get(route('admin.delegates', ['filters' => ['claimed', 'unclaimed', 'standby']]))
        ->assertInertia(fn (Assert $page) => $page
            ->where('delegates.data', fn ($delegates) => collect($delegates)->pluck('username')->all() === ['standby_claimed', 'standby_unranked']),
        );
});

it('should only list delegates with the requested status that match the filters', function () {
    seedAdminDelegates();

    $this->actingAs($this->admin)
        ->get(route('admin.delegates', ['status' => 'active', 'filters' => ['unclaimed']]))
        ->assertInertia(fn (Assert $page) => $page
            ->where('delegates.data', fn ($delegates) => collect($delegates)->pluck('username')->all() === ['active_unclaimed']),
        );
});

it('should ignore unknown and repeated filters', function () {
    seedAdminDelegates();

    $this->actingAs($this->admin)
        ->get(route('admin.delegates', ['filters' => ['unknown', 'unclaimed', 'unclaimed', ['nested']]]))
        ->assertInertia(fn (Assert $page) => $page
            ->where('filters', ['unclaimed'])
            ->where('delegates.meta.total', 3),
        );
});

it('should only list active claimed delegates that have not confirmed the latest release to notify', function () {
    seedAdminDelegates();
    Delegate::factory()->claimed()->create(['username' => 'active_confirmed', 'rank' => 2])
        ->upgrades()->create(['release_id' => Release::latestPublished()?->id]);

    $this->actingAs($this->admin)
        ->get(route('admin.delegates', ['to_notify' => 1]))
        ->assertInertia(fn (Assert $page) => $page
            ->where('toNotify', true)
            ->where('delegates.data', fn ($delegates) => collect($delegates)->pluck('username')->all() === ['active_claimed']),
        );
});

it('should only list delegates to notify that match the filters', function () {
    seedAdminDelegates();

    $this->actingAs($this->admin)
        ->get(route('admin.delegates', ['to_notify' => 1, 'filters' => ['unclaimed']]))
        ->assertInertia(fn (Assert $page) => $page->where('delegates.meta.total', 0));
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
