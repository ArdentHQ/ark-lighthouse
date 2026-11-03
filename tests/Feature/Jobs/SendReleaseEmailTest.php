<?php

declare(strict_types=1);

use App\Jobs\SendReleaseEmail;
use App\Mail\ReleasePublished;
use App\Models\Delegate;
use App\Models\Release;
use App\Models\User;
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

it('should mark the emailed delegates as notified', function () {
    $this->freezeSecond();
    $user = User::factory()->create();
    $emailed = Delegate::factory()->claimed($user)->create();
    $resigned = Delegate::factory()->claimed($user)->resigned()->create();
    $otherUsers = Delegate::factory()->claimed()->create();

    new SendReleaseEmail(Release::factory()->published()->create(), $user, null)->handle();

    expect($emailed->refresh()->notified_at)->toEqual(now())
        ->and($resigned->refresh()->notified_at)->toBeNull()
        ->and($otherUsers->refresh()->notified_at)->toBeNull();
});

it('should not email about a release that was unpublished before their turn', function () {
    $user = User::factory()->create();
    $delegate = Delegate::factory()->claimed($user)->create(['notified_at' => null]);

    new SendReleaseEmail(Release::factory()->create(), $user, null)->handle();

    Mail::assertNothingSent();
    expect($delegate->refresh()->notified_at)->toBeNull();
});

it('should not email a user whose delegates all resigned before their turn', function () {
    $user = User::factory()->create();
    Delegate::factory()->claimed($user)->resigned()->create();

    new SendReleaseEmail(Release::factory()->published()->create(), $user, null)->handle();

    Mail::assertNothingSent();
});
