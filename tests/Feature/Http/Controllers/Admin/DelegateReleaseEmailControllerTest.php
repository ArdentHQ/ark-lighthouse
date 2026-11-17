<?php

declare(strict_types=1);

use App\Enums\ReleaseType;
use App\Jobs\SendReleaseEmail;
use App\Mail\ReleasePublished;
use App\Models\Delegate;
use App\Models\Release;
use App\Models\ReleaseNotification;
use App\Models\User;
use Illuminate\Mail\Mailable;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Facades\Queue;
use Tests\Fixtures\TestDelegate;

beforeEach(fn () => Notification::fake());

it('should email the verified owners of the delegate about the latest published release', function () {
    $owner = User::factory()->create();
    $unverifiedOwner = User::factory()->unverified()->create();
    $delegate = Delegate::factory()->claimed($owner)->create();
    $delegate->users()->attach($unverifiedOwner);
    Release::factory()->published()->create(['published_at' => now()->subWeek()]);
    $latest = Release::factory()->published()->create();

    $this->actingAs(User::factory()->admin()->create())
        ->post(route('admin.delegates.release-email', $delegate))
        ->assertOk()
        ->assertJson(['type' => 'success', 'title' => 'Email sent']);

    expect(sentNotificationMails()->contains(fn (Mailable $mail): bool => $mail instanceof ReleasePublished && $mail->hasTo($owner->email) && $mail->release->is($latest)))->toBeTrue();
    expect(sentNotificationMails())->toHaveCount(1);
    expect(ReleaseNotification::query()->where('delegate_id', $delegate->id)->where('user_id', $owner->id)->exists())->toBeTrue();
});

it('should email the owners of a delegate without a username', function () {
    $owner = User::factory()->create();
    Delegate::factory()->claimed($owner)->create(TestDelegate::Alpha->attributes(withUsername: false));
    Release::factory()->published()->create();

    $this->actingAs(User::factory()->admin()->create())
        ->post('/admin/delegates/'.TestDelegate::Alpha->address().'/release-email')
        ->assertOk()
        ->assertJsonPath('message', 'The owner of '.TestDelegate::Alpha->address().' is being emailed about Core '.Release::query()->sole()->version.'.');

    expect(sentNotificationMails()->contains(fn (Mailable $mail): bool => $mail instanceof ReleasePublished && $mail->hasTo($owner->email)))->toBeTrue();
});

it('should keep the emails still queued by the send in progress going', function () {
    $waitingUser = User::factory()->create();
    Delegate::factory()->claimed($waitingUser)->create();
    $delegate = Delegate::factory()->claimed()->create();
    $release = Release::factory()->published()->create();
    $waitingEmail = queueReleaseEmail($release, $waitingUser);

    $this->actingAs(User::factory()->admin()->create())
        ->post(route('admin.delegates.release-email', $delegate));

    runQueuedEmail($waitingEmail);
    runQueuedEmail(Queue::pushed(SendReleaseEmail::class)->last());

    expect(sentNotificationMails()->contains(fn (Mailable $mail): bool => $mail instanceof ReleasePublished && $mail->hasTo($waitingUser->email)))->toBeTrue();
    expect(sentNotificationMails()->contains(fn (Mailable $mail): bool => $mail instanceof ReleasePublished && $mail->hasTo($delegate->users->sole()->email)))->toBeTrue();
});

it('should respect the owner opting out of regular release emails only', function (ReleaseType $type, int $expected) {
    $owner = User::factory()->create();
    $owner->forceFill(['notify_releases' => false])->save();
    $delegate = Delegate::factory()->claimed($owner)->create();
    Release::factory()->published()->create(['type' => $type]);

    $this->actingAs(User::factory()->admin()->create())
        ->post(route('admin.delegates.release-email', $delegate));

    expect(sentNotificationMails())->toHaveCount($expected);
})->with([
    'regular release' => [ReleaseType::Regular, 0],
    'network upgrade' => [ReleaseType::NetworkUpgrade, 1],
]);

it('should tell the admin when no owner can receive the email', function () {
    $delegate = Delegate::factory()->create();
    Release::factory()->published()->create();

    $this->actingAs(User::factory()->admin()->create())
        ->post(route('admin.delegates.release-email', $delegate))
        ->assertOk()
        ->assertJson(['type' => 'error', 'title' => 'Email not sent']);

    expect(sentNotificationMails())->toBeEmpty();
});

it('should name a delegate without a username by its address when no owner can receive the email', function () {
    Delegate::factory()->create(TestDelegate::Alpha->attributes(withUsername: false));
    Release::factory()->published()->create();

    $this->actingAs(User::factory()->admin()->create())
        ->post('/admin/delegates/'.TestDelegate::Alpha->address().'/release-email')
        ->assertJsonPath('message', 'No owner of '.TestDelegate::Alpha->address().' can receive release emails. They may be unverified or opted out.');
});

it('should not email about a release before one is published', function () {
    $delegate = Delegate::factory()->claimed()->create();
    Release::factory()->create();

    $this->actingAs(User::factory()->admin()->create())
        ->post(route('admin.delegates.release-email', $delegate))
        ->assertConflict();

    expect(sentNotificationMails())->toBeEmpty();
});

it('should not email the owner of a resigned delegate', function () {
    $delegate = Delegate::factory()->claimed()->resigned()->create();
    Release::factory()->published()->create();

    $this->actingAs(User::factory()->admin()->create())
        ->post(route('admin.delegates.release-email', $delegate))
        ->assertConflict();

    expect(sentNotificationMails())->toBeEmpty();
});

it('should not email the owners of a delegate that already confirmed the latest release', function () {
    $delegate = Delegate::factory()->claimed()->create();
    $release = Release::factory()->published()->create();
    $delegate->upgrades()->create(['release_id' => $release->id]);

    $this->actingAs(User::factory()->admin()->create())
        ->post(route('admin.delegates.release-email', $delegate))
        ->assertConflict();

    expect(sentNotificationMails())->toBeEmpty();
});

it('should forbid users without admin access from emailing delegates', function () {
    $delegate = Delegate::factory()->claimed()->create();
    Release::factory()->published()->create();

    $this->actingAs(User::factory()->create())
        ->post(route('admin.delegates.release-email', $delegate))
        ->assertForbidden();

    expect(sentNotificationMails())->toBeEmpty();
});
