<?php

declare(strict_types=1);

use App\Enums\ReleaseType;
use App\Mail\ReleasePublished;
use App\Models\Delegate;
use App\Models\DelegateUpgrade;
use App\Models\Milestone;
use App\Models\Release;
use App\Models\ReleaseNotification;
use App\Models\User;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Once;

beforeEach(fn () => Mail::fake());

it('should email the user about their unresigned delegates by rank', function () {
    $user = User::factory()->create();
    Delegate::factory()->claimed($user)->create(['username' => 'second', 'rank' => 12]);
    Delegate::factory()->claimed($user)->create(['username' => 'first', 'rank' => 3]);
    Delegate::factory()->claimed($user)->resigned()->create(['username' => 'resigned']);
    $release = Release::factory()->published()->create();
    $email = queueReleaseEmail($release, $user);

    runQueuedEmail($email);

    Mail::assertSent(ReleasePublished::class, fn (ReleasePublished $mail) => $mail->hasTo($user->email)
        && $mail->release->is($release)
        && $mail->delegates->pluck('username')->all() === ['first', 'second']);
});

it('should show which of the user\'s delegates already confirmed the release', function () {
    $user = User::factory()->create();
    $release = Release::factory()->published()->create();
    Delegate::factory()->claimed($user)->create(['username' => 'pending', 'rank' => 1]);
    Delegate::factory()->claimed($user)->has(DelegateUpgrade::factory()->for($release), 'upgrades')->create(['username' => 'upgraded', 'rank' => 2]);
    $email = queueReleaseEmail($release, $user);

    runQueuedEmail($email);

    $mail = Mail::sent(ReleasePublished::class)->sole();
    $mail->assertSeeInOrderInText(['pending (Not confirmed)', 'upgraded (Confirmed)']);
    $mail->assertSeeInOrderInHtml(['pending', 'Not confirmed', 'upgraded', 'status-confirmed', 'Confirmed']);
});

it('should show the activation of the milestones linked when the email is sent', function () {
    fakeBlockRate(height: 30_000_000);
    Milestone::factory()->create(['height' => 30_010_800]);
    Milestone::factory()->create(['height' => 30_005_400]);
    $user = User::factory()->create();
    Delegate::factory()->claimed($user)->create();
    $release = Release::factory()->published()->create();
    $email = queueReleaseEmail($release, $user);
    $release->milestones()->attach([30_010_800, 30_005_400]);

    runQueuedEmail($email);

    Mail::assertSent(ReleasePublished::class, fn (ReleasePublished $mail) => $mail->activation?->height === 30_005_400);
});

it('should estimate the activation from the block rate measured when the send started', function () {
    fakeBlockRate(height: 30_000_000);
    Milestone::factory()->create(['height' => 30_005_400]);
    $user = User::factory()->create();
    Delegate::factory()->claimed($user)->create();
    $release = Release::factory()->published()->create();
    $release->milestones()->attach(30_005_400);
    $email = queueReleaseEmail($release, $user);
    Cache::flush();
    Once::flush();

    runQueuedEmail($email);

    Http::assertSentCount(2);
    Mail::assertSent(ReleasePublished::class, fn (ReleasePublished $mail) => $mail->activation?->height === 30_005_400);
});

it('should record the email to the user for each emailed delegate, keeping earlier sends', function () {
    $user = User::factory()->create();
    $emailed = Delegate::factory()->claimed($user)->create();
    Delegate::factory()->claimed($user)->resigned()->create();
    Delegate::factory()->claimed()->create();
    $release = Release::factory()->published()->create();

    runQueuedEmail(queueReleaseEmail($release, $user));
    runQueuedEmail(queueReleaseEmail($release, $user));

    expect(ReleaseNotification::query()->get(['user_id', 'delegate_id'])->toArray())->toBe([
        ['user_id' => $user->id, 'delegate_id' => $emailed->id],
        ['user_id' => $user->id, 'delegate_id' => $emailed->id],
    ]);
});

it('should email the user once when a failed send is retried', function () {
    $user = User::factory()->create();
    Delegate::factory()->claimed($user)->create();
    $release = Release::factory()->published()->create();
    $email = queueReleaseEmail($release, $user);
    $mailer = Mail::getFacadeRoot();
    Mail::shouldReceive('to')->andThrow(new RuntimeException('SMTP unavailable'));

    expect(fn () => runQueuedEmail($email))->toThrow(RuntimeException::class);
    expect(ReleaseNotification::query()->exists())->toBeFalse();

    Mail::swap($mailer);
    runQueuedEmail($email);

    Mail::assertSentCount(1);
    expect(ReleaseNotification::query()->count())->toBe(1);
});

it('should log each failed attempt and the email given up on', function () {
    Log::spy();
    $user = User::factory()->create();
    Delegate::factory()->claimed($user)->create();
    $release = Release::factory()->published()->create();
    $email = queueReleaseEmail($release, $user);
    Mail::shouldReceive('to')->andThrow(new RuntimeException('SMTP unavailable'));

    expect(fn () => runQueuedEmail($email))->toThrow(RuntimeException::class);
    $email->failed(new RuntimeException('SMTP unavailable'));

    $context = ['release_id' => $release->id, 'user_id' => $user->id, 'send_id' => $email->sendId];
    Log::shouldHaveReceived('warning')->with('Release email attempt failed', [...$context, 'attempt' => 1, 'error' => 'SMTP unavailable']);
    Log::shouldHaveReceived('error')->with('Release email was not sent', [...$context, 'error' => 'SMTP unavailable']);
});

it('should not email about a release unpublished before their turn', function () {
    $user = User::factory()->create();
    Delegate::factory()->claimed($user)->create();
    $release = Release::factory()->published()->create();
    $email = queueReleaseEmail($release, $user);
    $release->update(['published_at' => null]);

    runQueuedEmail($email);

    Mail::assertNothingSent();
    expect(ReleaseNotification::query()->exists())->toBeFalse();
});

it('should respect a release preference turned off before their turn for regular releases only', function (ReleaseType $type, int $expected) {
    $user = User::factory()->create();
    Delegate::factory()->claimed($user)->create();
    $email = queueReleaseEmail(Release::factory()->published()->create(['type' => $type]), $user);
    $user->forceFill(['notify_releases' => false])->save();

    runQueuedEmail($email);

    Mail::assertSentCount($expected);
})->with([
    'regular release' => [ReleaseType::Regular, 0],
    'network upgrade' => [ReleaseType::NetworkUpgrade, 1],
]);

it('should not email a user whose delegates all resigned before their turn', function () {
    $user = User::factory()->create();
    $delegate = Delegate::factory()->claimed($user)->create();
    $email = queueReleaseEmail(Release::factory()->published()->create(), $user);
    $delegate->update(['is_resigned' => true]);

    runQueuedEmail($email);

    Mail::assertNothingSent();
});
