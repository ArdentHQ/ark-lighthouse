<?php

declare(strict_types=1);

use App\Enums\ReleaseType;
use App\Jobs\NotifyDelegatesOfRelease;
use App\Jobs\SendReleaseEmail;
use App\Models\Delegate;
use App\Models\Release;
use App\Models\User;
use Illuminate\Support\Facades\Mail;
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

it('should replace the send id so only the latest send goes out', function () {
    Delegate::factory()->claimed()->create();
    $release = Release::factory()->published()->create();

    new NotifyDelegatesOfRelease($release)->handle();
    new NotifyDelegatesOfRelease($release)->handle();

    [$previous, $latest] = Queue::pushed(SendReleaseEmail::class)->values()->all();

    expect($release->refresh()->notification_send_id)->toBe($latest->sendId)
        ->not->toBe($previous->sendId);
});

it('should start over when the release is sent again mid-way, skipping the emails still waiting', function () {
    Mail::fake();
    fakeBlockRate();
    Delegate::factory()->count(3)->claimed()->create();
    $release = Release::factory()->published()->create();
    $runFromQueue = fn (SendReleaseEmail $job) => unserialize(serialize($job))->handle();

    new NotifyDelegatesOfRelease($release)->handle();
    $firstSend = Queue::pushed(SendReleaseEmail::class)->values();
    $runFromQueue($firstSend->first());

    new NotifyDelegatesOfRelease($release)->handle();
    $firstSend->skip(1)->each($runFromQueue);

    Mail::assertSentCount(1);

    Queue::pushed(SendReleaseEmail::class)->values()->slice(3)->each($runFromQueue);

    Mail::assertSentCount(4);
});

it('should not email about a release unpublished before the send started', function () {
    Delegate::factory()->claimed()->create();
    $release = Release::factory()->create();

    new NotifyDelegatesOfRelease($release)->handle();

    Queue::assertNothingPushed();
    expect($release->refresh()->notification_send_id)->toBeNull();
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
