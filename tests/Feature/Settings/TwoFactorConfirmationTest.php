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

    $this->travel(15)->minutes();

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
    'disable without a code' => ['DELETE', 'two-factor.disable', []],
    'replace the secret' => ['POST', 'two-factor.enable', ['force' => true]],
]);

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
