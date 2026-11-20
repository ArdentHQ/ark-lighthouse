<?php

declare(strict_types=1);

use App\Enums\ReleaseType;
use App\Jobs\SendReleaseEmail;
use App\Mail\ReleasePublished;
use App\Models\Delegate;
use App\Models\Release;
use App\Models\User;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Facades\Queue;

beforeEach(function () {
    Notification::fake();
    Cache::forever(Delegate::ACTIVE_COUNT_CACHE_KEY, 10);
});

it('should list the unconfirmed active delegates whose owners can be emailed, by rank', function () {
    $release = Release::factory()->published()->create(['type' => ReleaseType::NetworkUpgrade]);
    $second = Delegate::factory()->claimed()->create(['rank' => 2, 'username' => 'orbit']);
    $first = Delegate::factory()->claimed()->create(['rank' => 1, 'username' => 'nova_node']);
    Delegate::factory()->claimed()->create(['rank' => 3])->upgrades()->create(['release_id' => $release->id]);
    Delegate::factory()->claimed(User::factory()->unverified()->create())->create(['rank' => 4]);
    Delegate::factory()->create(['rank' => 5]);
    Delegate::factory()->claimed()->create(['rank' => 11]);

    $this->actingAs(User::factory()->admin()->create())
        ->getJson(route('admin.releases.reminders.index', $release))
        ->assertOk()
        ->assertJsonPath('pendingCount', 4)
        ->assertJsonPath('recipients', [
            ['address' => $first->address, 'username' => 'nova_node', 'rank' => 1],
            ['address' => $second->address, 'username' => 'orbit', 'rank' => 2],
        ]);
});

it('should leave out owners who opted out of regular release emails', function () {
    $release = Release::factory()->published()->create(['type' => ReleaseType::Regular]);
    $optedOut = User::factory()->create();
    $optedOut->forceFill(['notify_releases' => false])->save();
    Delegate::factory()->claimed($optedOut)->create(['rank' => 1]);

    $this->actingAs(User::factory()->admin()->create())
        ->getJson(route('admin.releases.reminders.index', $release))
        ->assertOk()
        ->assertJsonPath('recipients', []);
});

it('should email the owners of the selected delegates only', function () {
    $release = Release::factory()->published()->create(['type' => ReleaseType::NetworkUpgrade]);
    $owner = User::factory()->create();
    $otherOwner = User::factory()->create();
    $selected = Delegate::factory()->claimed($owner)->create(['rank' => 1]);
    Delegate::factory()->claimed($otherOwner)->create(['rank' => 2]);

    $this->actingAs(User::factory()->admin()->create())
        ->postJson(route('admin.releases.reminders.store', $release), ['delegates' => [$selected->address]])
        ->assertOk()
        ->assertJson(['delegateCount' => 1]);

    expect(sentNotificationMails())->toHaveCount(1);
    expect(sentNotificationMails()->sole())->toBeInstanceOf(ReleasePublished::class);
    expect(sentNotificationMails()->sole()->hasTo($owner->email))->toBeTrue();
    expect(sentNotificationMails()->sole()->release->is($release))->toBeTrue();
});

it('should send one email to an owner of several selected delegates', function () {
    Queue::fake([SendReleaseEmail::class]);
    $release = Release::factory()->published()->create();
    $owner = User::factory()->create();
    $first = Delegate::factory()->claimed($owner)->create(['rank' => 1]);
    $second = Delegate::factory()->create(['rank' => 2]);
    $second->users()->attach($owner);

    $this->actingAs(User::factory()->admin()->create())
        ->postJson(route('admin.releases.reminders.store', $release), ['delegates' => [$first->address, $second->address]])
        ->assertOk()
        ->assertJson(['delegateCount' => 2]);

    Queue::assertPushed(SendReleaseEmail::class, 1);
});

it('should refuse to remind a delegate that already confirmed the release', function () {
    $release = Release::factory()->published()->create();
    $confirmed = Delegate::factory()->claimed()->create(['rank' => 1]);
    $confirmed->upgrades()->create(['release_id' => $release->id]);

    $this->actingAs(User::factory()->admin()->create())
        ->postJson(route('admin.releases.reminders.store', $release), ['delegates' => [$confirmed->address]])
        ->assertUnprocessable()
        ->assertJsonValidationErrors('delegates');

    expect(sentNotificationMails())->toBeEmpty();
});

it('should require at least one selected delegate', function () {
    $release = Release::factory()->published()->create();

    $this->actingAs(User::factory()->admin()->create())
        ->postJson(route('admin.releases.reminders.store', $release), ['delegates' => []])
        ->assertUnprocessable()
        ->assertJsonValidationErrors('delegates');
});

it('should not send reminders about a draft', function () {
    $release = Release::factory()->create();
    $delegate = Delegate::factory()->claimed()->create(['rank' => 1]);

    $this->actingAs(User::factory()->admin()->create())
        ->postJson(route('admin.releases.reminders.store', $release), ['delegates' => [$delegate->address]])
        ->assertConflict();

    expect(sentNotificationMails())->toBeEmpty();
});

it('should forbid users without admin access', function () {
    $release = Release::factory()->published()->create();
    $delegate = Delegate::factory()->claimed()->create(['rank' => 1]);

    $this->actingAs(User::factory()->create())
        ->getJson(route('admin.releases.reminders.index', $release))
        ->assertForbidden();

    $this->actingAs(User::factory()->create())
        ->postJson(route('admin.releases.reminders.store', $release), ['delegates' => [$delegate->address]])
        ->assertForbidden();

    expect(sentNotificationMails())->toBeEmpty();
});
