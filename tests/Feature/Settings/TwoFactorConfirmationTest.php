<?php

declare(strict_types=1);

use App\Models\User;
use Inertia\Testing\AssertableInertia as Assert;
use Laravel\Fortify\Contracts\TwoFactorAuthenticationProvider;
use PragmaRX\Google2FA\Google2FA;

/**
 * @return array{0: User, 1: string}
 */
function userWithTwoFactorSecret(): array
{
    $secret = app(TwoFactorAuthenticationProvider::class)->generateSecretKey();

    return [User::factory()->withTwoFactor()->create(['two_factor_secret' => encrypt($secret)]), $secret];
}

dataset('sensitive settings', [
    'change email' => fn () => ['put', route('pending-email.update'), ['email' => 'new@example.com']],
    'change password' => fn () => ['put', route('user-password.update'), [
        'current_password' => 'password',
        'password' => 'new-password',
        'password_confirmation' => 'new-password',
    ]],
    'regenerate recovery codes' => fn () => ['post', route('two-factor.regenerate-recovery-codes'), []],
    'delete account' => fn () => ['delete', route('profile.destroy'), ['confirmation' => 'DELETE']],
]);

it('asks for a two-factor code before changing sensitive settings', function (string $method, string $url, array $payload) {
    [$user] = userWithTwoFactorSecret();

    $this->actingAs($user)
        ->from(route('settings.edit'))
        ->{$method}($url, $payload)
        ->assertSessionHasErrors('two_factor')
        ->assertRedirect(route('settings.edit'));

    expect($user->fresh())->not->toBeNull()
        ->email->toBe($user->email)
        ->pending_email->toBeNull();
})->with('sensitive settings');

it('allows sensitive settings once a valid code was entered', function (string $method, string $url, array $payload) {
    [$user, $secret] = userWithTwoFactorSecret();

    $this->actingAs($user)
        ->post(route('two-factor.confirm-access'), ['code' => app(Google2FA::class)->getCurrentOtp($secret)])
        ->assertSessionHasNoErrors();

    $this->{$method}($url, $payload)->assertSessionDoesntHaveErrors('two_factor');
})->with('sensitive settings');

it('asks for a new code once the confirmation expires', function () {
    [$user, $secret] = userWithTwoFactorSecret();

    $this->actingAs($user)
        ->post(route('two-factor.confirm-access'), ['code' => app(Google2FA::class)->getCurrentOtp($secret)]);

    $this->travel(config('auth.two_factor_timeout'))->seconds();

    $this->put(route('pending-email.update'), ['email' => 'new@example.com'])
        ->assertSessionHasErrors('two_factor');
});

it('rejects a missing or wrong code', function (array $payload) {
    [$user] = userWithTwoFactorSecret();

    $this->actingAs($user)
        ->post(route('two-factor.confirm-access'), $payload)
        ->assertSessionHasErrors('code');

    $this->get(route('settings.edit'))
        ->assertInertia(fn (Assert $page) => $page->where('isTwoFactorConfirmed', false));
})->with([
    'missing code' => [[]],
    'wrong code' => [['code' => '000000']],
]);

it('accepts a recovery code once and uses it up', function () {
    $user = User::factory()->withTwoFactor()->create();

    $this->actingAs($user)
        ->post(route('two-factor.confirm-access'), ['recovery_code' => 'recovery-code-1'])
        ->assertSessionHasNoErrors();

    expect($user->refresh()->recoveryCodes())
        ->not->toContain('recovery-code-1')
        ->toHaveCount(1);

    $this->post(route('two-factor.confirm-access'), ['recovery_code' => 'recovery-code-1'])
        ->assertSessionHasErrors('recovery_code');
});

it('rejects a recovery code when the account has none', function () {
    $this->actingAs(User::factory()->create())
        ->post(route('two-factor.confirm-access'), ['recovery_code' => 'recovery-code-1'])
        ->assertSessionHasErrors('recovery_code');
});

it('disables two-factor authentication with a recovery code', function () {
    $user = User::factory()->withTwoFactor()->create();

    $this->actingAs($user)
        ->delete(route('two-factor.disable-confirmed'), ['recovery_code' => 'recovery-code-1'])
        ->assertSessionHasNoErrors();

    expect($user->refresh()->hasEnabledTwoFactorAuthentication())->toBeFalse();
});

it('shows the settings page as confirmed after a valid code', function () {
    [$user, $secret] = userWithTwoFactorSecret();

    $this->actingAs($user)
        ->post(route('two-factor.confirm-access'), ['code' => app(Google2FA::class)->getCurrentOtp($secret)]);

    $this->get(route('settings.edit'))
        ->assertInertia(fn (Assert $page) => $page->where('isTwoFactorConfirmed', true));
});

it('locks the two-factor management routes until a code is entered', function (string $method, string $route, array $payload) {
    [$user, $secret] = userWithTwoFactorSecret();

    $this->actingAs($user)
        ->json($method, route($route), $payload)
        ->assertStatus(423);

    $user->refresh();

    expect($user->hasEnabledTwoFactorAuthentication())->toBeTrue()
        ->and(decrypt($user->two_factor_secret))->toBe($secret);
})->with([
    'secret key' => ['GET', 'two-factor.secret-key', []],
    'qr code' => ['GET', 'two-factor.qr-code', []],
    'recovery codes' => ['GET', 'two-factor.recovery-codes', []],
    'replace the secret' => ['POST', 'two-factor.enable', ['force' => true]],
]);

it('closes the fortify route that disables two-factor authentication without a code', function () {
    [$user, $secret] = userWithTwoFactorSecret();

    $this->actingAs($user)
        ->post(route('two-factor.confirm-access'), ['code' => app(Google2FA::class)->getCurrentOtp($secret)]);

    $this->deleteJson(route('two-factor.disable'))->assertNotFound();

    expect($user->refresh()->hasEnabledTwoFactorAuthentication())->toBeTrue();
});

it('lets users with an unverified email enter a code', function () {
    $secret = app(TwoFactorAuthenticationProvider::class)->generateSecretKey();
    $user = User::factory()->unverified()->withTwoFactor()->create(['two_factor_secret' => encrypt($secret)]);

    $this->actingAs($user)
        ->post(route('two-factor.confirm-access'), ['code' => app(Google2FA::class)->getCurrentOtp($secret)])
        ->assertSessionHasNoErrors();

    $this->put(route('pending-email.update'), ['email' => 'new@example.com'])
        ->assertSessionHasNoErrors();
});

it('limits how many codes can be tried', function () {
    [$user] = userWithTwoFactorSecret();

    $this->actingAs($user);

    foreach (range(1, 5) as $attempt) {
        $this->post(route('two-factor.confirm-access'), ['code' => '000000'])->assertSessionHasErrors('code');
    }

    $this->post(route('two-factor.confirm-access'), ['code' => '000000'])->assertTooManyRequests();
});

it('shows the setup secret and recovery codes while setting up two-factor authentication', function () {
    $user = User::factory()->create();
    $this->actingAs($user)->post(route('two-factor.enable'));

    $this->getJson(route('two-factor.secret-key'))->assertOk();
    $this->getJson(route('two-factor.qr-code'))->assertOk();

    $secret = decrypt($user->refresh()->two_factor_secret);

    $this->post(route('two-factor.confirm'), ['code' => app(Google2FA::class)->getCurrentOtp($secret)])
        ->assertSessionHasNoErrors();

    $this->getJson(route('two-factor.recovery-codes'))->assertOk();
});

it('does not ask for a code when two-factor authentication is disabled', function () {
    $this->actingAs(User::factory()->create())
        ->put(route('pending-email.update'), ['email' => 'new@example.com'])
        ->assertSessionHasNoErrors();
});
