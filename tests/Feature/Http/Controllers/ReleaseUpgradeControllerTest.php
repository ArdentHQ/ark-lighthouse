<?php

declare(strict_types=1);

use App\Models\Delegate;
use App\Models\DelegateUpgrade;
use App\Models\Release;
use App\Models\User;
use Tests\Fixtures\TestValidator;

it('confirms the upgrade of the selected delegates', function () {
    $user = User::factory()->create();
    $release = Release::factory()->published()->create();
    $alpha = Delegate::factory()->claimed($user)->create(['address' => TestValidator::Alpha->address()]);
    $bravo = Delegate::factory()->claimed($user)->create(['address' => TestValidator::Bravo->address()]);

    $this->actingAs($user)
        ->from(route('dashboard'))
        ->post(route('releases.upgrades.store', $release), ['delegates' => [TestValidator::Alpha->address()]])
        ->assertRedirect(route('dashboard'));

    expect(Delegate::query()->upgradedTo($release)->pluck('id')->all())->toBe([$alpha->id])
        ->and($bravo->upgrades()->exists())->toBeFalse();
});

it('keeps the first confirmation when a delegate confirms again', function () {
    $user = User::factory()->create();
    $release = Release::factory()->published()->create();
    $delegate = Delegate::factory()->claimed($user)->create(['address' => TestValidator::Alpha->address()]);
    $this->travelTo(now()->subDay(), fn () => $delegate->upgrades()->create(['release_id' => $release->id]));
    $confirmedAt = DelegateUpgrade::query()->sole()->created_at;

    $this->actingAs($user)
        ->post(route('releases.upgrades.store', $release), ['delegates' => [TestValidator::Alpha->address()]]);

    expect(DelegateUpgrade::query()->sole()->created_at->equalTo($confirmedAt))->toBeTrue();
});

it('keeps the confirmations of earlier releases', function () {
    $user = User::factory()->create();
    $earlier = Release::factory()->published()->create();
    $latest = Release::factory()->published()->create();
    $delegate = Delegate::factory()->claimed($user)->create(['address' => TestValidator::Alpha->address()]);
    $delegate->upgrades()->create(['release_id' => $earlier->id]);

    $this->actingAs($user)
        ->post(route('releases.upgrades.store', $latest), ['delegates' => [TestValidator::Alpha->address()]]);

    expect($delegate->upgrades()->pluck('release_id')->sort()->values()->all())->toBe([$earlier->id, $latest->id]);
});

it('rejects delegates claimed by another account', function () {
    $user = User::factory()->create();
    $release = Release::factory()->published()->create();
    Delegate::factory()->claimed()->create(['address' => TestValidator::Charlie->address()]);

    $this->actingAs($user)
        ->post(route('releases.upgrades.store', $release), ['delegates' => [TestValidator::Charlie->address()]])
        ->assertSessionHasErrors('delegates.0');

    expect(DelegateUpgrade::query()->exists())->toBeFalse();
});

it('rejects an empty selection', function () {
    $this->actingAs(User::factory()->create())
        ->post(route('releases.upgrades.store', Release::factory()->published()->create()), ['delegates' => []])
        ->assertSessionHasErrors('delegates');
});

it('forbids confirming a draft release', function () {
    $user = User::factory()->create();
    Delegate::factory()->claimed($user)->create(['address' => TestValidator::Alpha->address()]);

    $this->actingAs($user)
        ->post(route('releases.upgrades.store', Release::factory()->create()), ['delegates' => [TestValidator::Alpha->address()]])
        ->assertForbidden();
});

it('redirects guests to the login page', function () {
    $this->post(route('releases.upgrades.store', Release::factory()->published()->create()), ['delegates' => [TestValidator::Alpha->address()]])
        ->assertRedirect(route('login'));
});

it('removes the confirmations of the selected delegates for the release only', function () {
    $user = User::factory()->create();
    $earlier = Release::factory()->published()->create();
    $latest = Release::factory()->published()->create();
    $alpha = Delegate::factory()->claimed($user)->create(['address' => TestValidator::Alpha->address()]);
    $bravo = Delegate::factory()->claimed($user)->create(['address' => TestValidator::Bravo->address()]);
    $alpha->upgrades()->create(['release_id' => $earlier->id]);
    $alpha->upgrades()->create(['release_id' => $latest->id]);
    $bravo->upgrades()->create(['release_id' => $latest->id]);

    $this->actingAs($user)
        ->from(route('dashboard'))
        ->delete(route('releases.upgrades.destroy', $latest), ['delegates' => [TestValidator::Alpha->address()]])
        ->assertRedirect(route('dashboard'));

    expect($alpha->upgrades()->pluck('release_id')->all())->toBe([$earlier->id])
        ->and($bravo->upgrades()->pluck('release_id')->all())->toBe([$latest->id]);
});

it('does not remove the confirmations of another account', function () {
    $release = Release::factory()->published()->create();
    $delegate = Delegate::factory()->claimed()->create(['address' => TestValidator::Charlie->address()]);
    $delegate->upgrades()->create(['release_id' => $release->id]);

    $this->actingAs(User::factory()->create())
        ->delete(route('releases.upgrades.destroy', $release), ['delegates' => [TestValidator::Charlie->address()]])
        ->assertSessionHasErrors('delegates.0');

    expect($delegate->upgrades()->exists())->toBeTrue();
});
