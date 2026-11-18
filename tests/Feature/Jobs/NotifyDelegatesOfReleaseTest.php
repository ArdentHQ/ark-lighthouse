<?php

declare(strict_types=1);

use App\Enums\ReleaseType;
use App\Jobs\NotifyDelegatesOfRelease;
use App\Jobs\SendReleaseEmail;
use App\Models\Delegate;
use App\Models\Milestone;
use App\Models\Release;
use App\Models\User;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Facades\Queue;

beforeEach(fn () => Queue::fake());

it('should queue an email for each user managing an unresigned delegate', function () {
    $user = User::factory()->create();
    Delegate::factory()->claimed($user)->create();
    Delegate::factory()->claimed($user)->create();
    $release = Release::factory()->published()->create();

    new NotifyDelegatesOfRelease($release)->handle();

    Queue::assertPushed(SendReleaseEmail::class, 1);
    Queue::assertPushed(SendReleaseEmail::class, fn (SendReleaseEmail $job) => $job->user->is($user) && $job->release->is($release));
});

it('should not count a send as an edit of the release', function () {
    $this->freezeSecond();
    $release = Release::factory()->published()->create(['updated_at' => now()->subDay()]);

    new NotifyDelegatesOfRelease($release)->handle();

    expect($release->fresh()->updated_at)->toEqual(now()->subDay());
});

it('should send each group of emails five minutes after the previous one', function () {
    $this->freezeSecond();
    Delegate::factory()->count(201)->claimed()->create();

    new NotifyDelegatesOfRelease(Release::factory()->published()->create())->handle();

    $sendTimes = Queue::pushed(SendReleaseEmail::class)->countBy(fn (SendReleaseEmail $job): string => $job->delay->toDateTimeString());

    expect($sendTimes->all())->toBe([
        now()->toDateTimeString() => 100,
        now()->addMinutes(5)->toDateTimeString() => 100,
        now()->addMinutes(10)->toDateTimeString() => 1,
    ]);
});

it('should start over when the release is sent again mid-way, skipping the emails still waiting', function () {
    Notification::fake();
    fakeBlockRate();
    Delegate::factory()->count(3)->claimed()->create();
    $release = Release::factory()->published()->create();

    new NotifyDelegatesOfRelease($release)->handle();
    $firstSend = Queue::pushed(SendReleaseEmail::class)->values();
    runQueuedEmail($firstSend->first());

    new NotifyDelegatesOfRelease($release)->handle();
    $firstSend->skip(1)->each(runQueuedEmail(...));

    expect(sentNotificationMails())->toHaveCount(1);

    Queue::pushed(SendReleaseEmail::class)->values()->slice(3)->each(runQueuedEmail(...));

    expect(sentNotificationMails())->toHaveCount(4);
});

it('should not email about a release unpublished before the send started', function () {
    Delegate::factory()->claimed()->create();
    $release = Release::factory()->create();

    new NotifyDelegatesOfRelease($release)->handle();

    Queue::assertNothingPushed();
});

it('should not email users without a verified email or an unresigned delegate', function () {
    Delegate::factory()->claimed(User::factory()->unverified()->create())->create();
    Delegate::factory()->claimed()->resigned()->create();
    User::factory()->create();

    new NotifyDelegatesOfRelease(Release::factory()->published()->create())->handle();

    Queue::assertNothingPushed();
});

it('should respect the release preference for regular releases only', function (ReleaseType $type, int $expected) {
    Delegate::factory()->claimed(User::factory()->create(['notify_releases' => false]))->create();

    new NotifyDelegatesOfRelease(Release::factory()->published()->create(['type' => $type]))->handle();

    Queue::assertPushed(SendReleaseEmail::class, $expected);
})->with([
    'regular release' => [ReleaseType::Regular, 0],
    'network upgrade' => [ReleaseType::NetworkUpgrade, 1],
]);

it('should record the activation estimate of the milestones the emails announce', function () {
    Http::preventStrayRequests();
    fakeBlockRate(height: 30_000_000, forgedAt: 1_800_000_000, secondsPerBlock: 8.0);
    $release = Release::factory()->published()->create();
    $release->milestones()->attach(Milestone::factory()->create(['height' => 30_005_400])->height);

    new NotifyDelegatesOfRelease($release)->handle();

    $this->assertDatabaseHas('milestone_release', ['milestone_height' => 30_005_400, 'announced_activates_at' => '2027-01-15 20:00:00']);
});

it('should leave the milestones to be announced later when the chain cannot be reached', function () {
    Http::preventStrayRequests();
    Http::fake(['api.ark.io/api/blocks/last' => Http::response(status: 503)]);
    $release = Release::factory()->published()->create();
    $release->milestones()->attach(Milestone::factory()->create(['height' => 30_005_400])->height);

    new NotifyDelegatesOfRelease($release)->handle();

    $this->assertDatabaseHas('milestone_release', ['milestone_height' => 30_005_400, 'announced_activates_at' => null]);
});
