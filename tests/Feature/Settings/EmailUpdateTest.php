<?php

declare(strict_types=1);

use App\Mail\EmailAddressChanged;
use App\Models\User;
use App\Notifications\VerifyNewEmail;
use Illuminate\Notifications\AnonymousNotifiable;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Facades\URL;

function pendingEmailVerificationUrl(User $user, ?string $hash = null): string
{
    return URL::temporarySignedRoute('pending-email.verify', now()->addHour(), [
        'id' => $user->id,
        'hash' => $hash ?? sha1((string) $user->pending_email),
    ]);
}

it('keeps the current email and sends a link to the new one', function () {
    Notification::fake();

    $user = User::factory()->create(['email' => 'old@example.com']);

    $this->actingAs($user)
        ->from(route('settings.edit'))
        ->put(route('pending-email.update'), ['email' => 'new@example.com'])
        ->assertRedirect(route('settings.edit'))
        ->assertInertiaFlash('toast.title', 'Check your inbox');

    expect($user->refresh())
        ->email->toBe('old@example.com')
        ->pending_email->toBe('new@example.com');

    Notification::assertSentTo(
        new AnonymousNotifiable,
        VerifyNewEmail::class,
        fn (VerifyNewEmail $notification, array $channels, AnonymousNotifiable $notifiable) => $notifiable->routes['mail'] === 'new@example.com'
            && str_contains($notification->toMail($notifiable)->verificationUrl, route('pending-email.verify', ['id' => $user->id, 'hash' => sha1('new@example.com')])),
    );
});

it('rejects an email that is invalid or already taken', function (string $email) {
    User::factory()->create(['email' => 'taken@example.com']);

    $this->actingAs(User::factory()->create(['email' => 'mine@example.com']))
        ->put(route('pending-email.update'), ['email' => $email])
        ->assertSessionHasErrors('email');
})->with(['not-an-email', 'taken@example.com', 'mine@example.com']);

it('limits email changes to three a week, verified or not', function () {
    Notification::fake();
    $this->freezeTime();

    $user = User::factory()->create(['email' => 'old@example.com']);

    foreach (['one', 'two', 'three'] as $name) {
        $this->actingAs($user)
            ->put(route('pending-email.update'), ['email' => "{$name}@example.com"])
            ->assertSessionHasNoErrors();
    }

    $this->actingAs($user)
        ->put(route('pending-email.update'), ['email' => 'four@example.com'])
        ->assertSessionHasErrors(['email' => 'You can change your email address 3 times a week. Try again 1 week from now.']);

    expect($user->refresh()->pending_email)->toBe('three@example.com');
    Notification::assertSentTimes(VerifyNewEmail::class, 3);

    $this->travel(1)->week();

    $this->actingAs($user)
        ->put(route('pending-email.update'), ['email' => 'four@example.com'])
        ->assertSessionHasNoErrors();
});

it('does not count rejected email changes towards the weekly limit', function () {
    Notification::fake();

    $user = User::factory()->create();

    foreach (range(1, 3) as $attempt) {
        $this->actingAs($user)->put(route('pending-email.update'), ['email' => 'not-an-email']);
    }

    $this->actingAs($user)
        ->put(route('pending-email.update'), ['email' => 'new@example.com'])
        ->assertSessionHasNoErrors();
});

it('replaces the email once the link is opened', function () {
    Mail::fake();

    $user = User::factory()->unverified()->create(['email' => 'old@example.com', 'pending_email' => 'new@example.com']);

    $this->actingAs($user)
        ->get(pendingEmailVerificationUrl($user))
        ->assertRedirect(route('settings.edit'))
        ->assertInertiaFlash('toast.title', 'Email updated');

    expect($user->refresh())
        ->email->toBe('new@example.com')
        ->pending_email->toBeNull()
        ->email_verified_at->not->toBeNull();

    Mail::assertSent(EmailAddressChanged::class, fn (EmailAddressChanged $mail) => $mail->hasTo('old@example.com') && $mail->newEmail === 'new@example.com');
});

it('drops the change when the new email was taken in the meantime', function () {
    Mail::fake();

    $user = User::factory()->create(['email' => 'old@example.com', 'pending_email' => 'new@example.com']);
    User::factory()->create(['email' => 'new@example.com']);

    $this->actingAs($user)
        ->get(pendingEmailVerificationUrl($user))
        ->assertRedirect(route('settings.edit'))
        ->assertInertiaFlash('toast.title', 'Email not updated');

    expect($user->refresh())
        ->email->toBe('old@example.com')
        ->pending_email->toBeNull();

    Mail::assertNothingSent();
});

it('rejects a link that does not match the pending email', function () {
    $user = User::factory()->create(['email' => 'old@example.com', 'pending_email' => 'new@example.com']);

    $this->actingAs($user)
        ->get(pendingEmailVerificationUrl($user, sha1('other@example.com')))
        ->assertForbidden();

    expect($user->refresh()->email)->toBe('old@example.com');
});

it('rejects a link once there is no pending email', function () {
    $user = User::factory()->create(['pending_email' => 'new@example.com']);
    $url = pendingEmailVerificationUrl($user);
    $user->forceFill(['pending_email' => null])->save();

    $this->actingAs($user)->get($url)->assertForbidden();
});

it('rejects a link meant for another account', function () {
    $owner = User::factory()->create(['pending_email' => 'new@example.com']);

    $this->actingAs(User::factory()->create(['pending_email' => 'new@example.com']))
        ->get(pendingEmailVerificationUrl($owner))
        ->assertForbidden();

    expect($owner->refresh()->email)->not->toBe('new@example.com');
});

it('rejects a link without a valid signature', function () {
    $user = User::factory()->create(['pending_email' => 'new@example.com']);

    $this->actingAs($user)
        ->get(route('pending-email.verify', ['id' => $user->id, 'hash' => sha1('new@example.com')]))
        ->assertForbidden();
});
