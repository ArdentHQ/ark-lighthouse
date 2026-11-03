<?php

declare(strict_types=1);

use App\Enums\ReleaseType;
use App\Jobs\SendReleaseEmail;
use App\Mail\ReleasePublished;
use App\Models\Delegate;
use App\Models\Milestone;
use App\Models\Release;
use App\Models\ReleaseNotification;
use App\Models\User;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Str;

beforeEach(function () {
    Mail::fake();
    $this->sendId = (string) Str::uuid();
    $this->release = Release::factory()->published()->create(['notification_send_id' => $this->sendId]);
});

it('should email the user about their unresigned delegates by rank', function () {
    $user = User::factory()->create();
    Delegate::factory()->claimed($user)->create(['username' => 'second', 'rank' => 12]);
    Delegate::factory()->claimed($user)->create(['username' => 'first', 'rank' => 3]);
    Delegate::factory()->claimed($user)->resigned()->create(['username' => 'resigned']);

    new SendReleaseEmail($this->release, $user, $this->sendId)->handle();

    Mail::assertSentCount(1);
    Mail::assertSent(ReleasePublished::class, fn (ReleasePublished $mail) => $mail->hasTo($user->email)
        && $mail->release->is($this->release)
        && $mail->delegates->pluck('username')->all() === ['first', 'second']);
});

it('should show the activation of the milestones linked when the email is sent', function () {
    fakeBlockRate(height: 30_000_000);
    Milestone::factory()->create(['height' => 30_010_800]);
    Milestone::factory()->create(['height' => 30_005_400]);
    $user = User::factory()->create();
    Delegate::factory()->claimed($user)->create();
    $job = new SendReleaseEmail($this->release, $user, $this->sendId);

    $this->release->milestones()->attach([30_010_800, 30_005_400]);
    $job->handle();

    Mail::assertSent(ReleasePublished::class, fn (ReleasePublished $mail) => $mail->activation?->height === 30_005_400);
});

it('should record the email for each emailed delegate, keeping earlier ones', function () {
    $user = User::factory()->create();
    $emailed = Delegate::factory()->claimed($user)->create();
    Delegate::factory()->claimed($user)->resigned()->create();
    Delegate::factory()->claimed()->create();

    new SendReleaseEmail($this->release, $user, $this->sendId)->handle();
    new SendReleaseEmail($this->release, $user, $this->sendId)->handle();

    expect(ReleaseNotification::query()->whereBelongsTo($this->release)->pluck('delegate_id')->all())->toBe([$emailed->id, $emailed->id]);
});

it('should skip an email whose release was sent again or unpublished before its turn', function (?string $currentSendId) {
    $user = User::factory()->create();
    Delegate::factory()->claimed($user)->create();
    $this->release->forceFill(['notification_send_id' => $currentSendId])->save();

    new SendReleaseEmail($this->release, $user, $this->sendId)->handle();

    Mail::assertNothingSent();
    expect(ReleaseNotification::query()->exists())->toBeFalse();
})->with([
    'sent again' => fn () => (string) Str::uuid(),
    'unpublished' => null,
]);

it('should skip an email whose release is a draft even when its send id matches', function () {
    $user = User::factory()->create();
    Delegate::factory()->claimed($user)->create();
    $this->release->forceFill(['published_at' => null])->save();

    new SendReleaseEmail($this->release, $user, $this->sendId)->handle();

    Mail::assertNothingSent();
});

it('should respect a release preference turned off before their turn for regular releases only', function (ReleaseType $type, int $expected) {
    $user = User::factory()->create();
    Delegate::factory()->claimed($user)->create();
    $this->release->update(['type' => $type]);
    $job = new SendReleaseEmail($this->release, $user, $this->sendId);

    $user->forceFill(['notify_releases' => false])->save();
    $job->handle();

    Mail::assertSentCount($expected);
})->with([
    'regular release' => [ReleaseType::Regular, 0],
    'network upgrade' => [ReleaseType::NetworkUpgrade, 1],
]);

it('should not email a user whose delegates all resigned before their turn', function () {
    $user = User::factory()->create();
    Delegate::factory()->claimed($user)->resigned()->create();

    new SendReleaseEmail($this->release, $user, $this->sendId)->handle();

    Mail::assertNothingSent();
});
