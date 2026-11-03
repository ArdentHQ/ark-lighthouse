<?php

declare(strict_types=1);

use App\Actions\Releases\NotifyDelegatesOfRelease;
use App\Enums\ReleaseType;
use App\Mail\ReleasePublished;
use App\Models\Delegate;
use App\Models\Milestone;
use App\Models\Release;
use App\Models\User;
use Illuminate\Support\Facades\Mail;

beforeEach(function () {
    Mail::fake();
    fakeBlockRate(height: 30_000_000);
});

it('should email each user about their unresigned delegates', function () {
    $user = User::factory()->create();
    Delegate::factory()->claimed($user)->create(['username' => 'second', 'rank' => 12]);
    Delegate::factory()->claimed($user)->create(['username' => 'first', 'rank' => 3]);
    Delegate::factory()->claimed($user)->resigned()->create(['username' => 'resigned']);
    $release = Release::factory()->published()->create();

    app(NotifyDelegatesOfRelease::class)->handle($release);

    Mail::assertQueuedCount(1);
    Mail::assertQueued(ReleasePublished::class, fn (ReleasePublished $mail) => $mail->hasTo($user->email)
        && $mail->release->is($release)
        && $mail->delegates->pluck('username')->all() === ['first', 'second']);
});

it('should mark the emailed delegates as notified', function () {
    $this->freezeSecond();
    $emailed = Delegate::factory()->claimed()->create();
    $unclaimed = Delegate::factory()->create();

    app(NotifyDelegatesOfRelease::class)->handle(Release::factory()->published()->create());

    expect($emailed->refresh()->notified_at)->toEqual(now())
        ->and($unclaimed->refresh()->notified_at)->toBeNull();
});

it('should include the activation of the nearest milestone', function () {
    Milestone::factory()->create(['height' => 30_010_800]);
    Milestone::factory()->create(['height' => 30_005_400]);
    $release = Release::factory()->published()->create();
    $release->milestones()->attach([30_010_800, 30_005_400]);
    Delegate::factory()->claimed()->create();

    app(NotifyDelegatesOfRelease::class)->handle($release);

    Mail::assertQueued(ReleasePublished::class, fn (ReleasePublished $mail) => $mail->activation?->height === 30_005_400);
});

it('should not email users without a verified email or an unresigned delegate', function () {
    Delegate::factory()->claimed(User::factory()->unverified()->create())->create();
    Delegate::factory()->claimed()->resigned()->create();
    User::factory()->create();

    app(NotifyDelegatesOfRelease::class)->handle(Release::factory()->published()->create());

    Mail::assertNothingQueued();
});

it('should respect the release preference for regular releases only', function (ReleaseType $type, int $expected) {
    Delegate::factory()->claimed(User::factory()->create(['notify_releases' => false]))->create();

    app(NotifyDelegatesOfRelease::class)->handle(Release::factory()->published()->create(['type' => $type]));

    Mail::assertQueuedCount($expected);
})->with([
    'regular release' => [ReleaseType::Regular, 0],
    'network upgrade' => [ReleaseType::NetworkUpgrade, 1],
]);
