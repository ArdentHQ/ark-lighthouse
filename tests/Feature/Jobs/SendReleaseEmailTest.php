<?php

declare(strict_types=1);

use App\Jobs\SendReleaseEmail;
use App\Mail\ReleasePublished;
use App\Models\Delegate;
use App\Models\Release;
use App\Models\ReleaseNotification;
use App\Models\User;
use Illuminate\Queue\Middleware\SkipIfBatchCancelled;
use Illuminate\Support\Facades\Mail;

beforeEach(fn () => Mail::fake());

it('should email the user about their unresigned delegates by rank', function () {
    $user = User::factory()->create();
    Delegate::factory()->claimed($user)->create(['username' => 'second', 'rank' => 12]);
    Delegate::factory()->claimed($user)->create(['username' => 'first', 'rank' => 3]);
    Delegate::factory()->claimed($user)->resigned()->create(['username' => 'resigned']);
    $release = Release::factory()->published()->create();

    new SendReleaseEmail($release, $user, null)->handle();

    Mail::assertSentCount(1);
    Mail::assertSent(ReleasePublished::class, fn (ReleasePublished $mail) => $mail->hasTo($user->email)
        && $mail->release->is($release)
        && $mail->delegates->pluck('username')->all() === ['first', 'second']);
});

it('should record the email for each emailed delegate, keeping earlier ones', function () {
    $user = User::factory()->create();
    $emailed = Delegate::factory()->claimed($user)->create();
    Delegate::factory()->claimed($user)->resigned()->create();
    Delegate::factory()->claimed()->create();
    $release = Release::factory()->published()->create();

    new SendReleaseEmail($release, $user, null)->handle();
    new SendReleaseEmail($release, $user, null, isUpdate: true)->handle();

    expect(ReleaseNotification::query()->pluck('delegate_id')->all())->toBe([$emailed->id, $emailed->id])
        ->and(ReleaseNotification::query()->whereBelongsTo($release)->count())->toBe(2);
});

it('should pass on whether the email is an update', function () {
    $user = User::factory()->create();
    Delegate::factory()->claimed($user)->create();

    new SendReleaseEmail(Release::factory()->published()->create(), $user, null, isUpdate: true)->handle();

    Mail::assertSent(ReleasePublished::class, fn (ReleasePublished $mail) => $mail->isUpdate);
});

it('should skip emails whose send was cancelled', function () {
    $job = new SendReleaseEmail(Release::factory()->published()->create(), User::factory()->create(), null);

    expect($job->middleware())->toContainOnlyInstancesOf(SkipIfBatchCancelled::class)->toHaveCount(1);
});

it('should not email about a release that was unpublished before their turn', function () {
    $user = User::factory()->create();
    Delegate::factory()->claimed($user)->create();

    new SendReleaseEmail(Release::factory()->create(), $user, null)->handle();

    Mail::assertNothingSent();
    expect(ReleaseNotification::query()->exists())->toBeFalse();
});

it('should not email a user whose delegates all resigned before their turn', function () {
    $user = User::factory()->create();
    Delegate::factory()->claimed($user)->resigned()->create();

    new SendReleaseEmail(Release::factory()->published()->create(), $user, null)->handle();

    Mail::assertNothingSent();
});
