<?php

use App\Enums\UserPermission;
use App\Models\User;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\Rules\Password;

it('requires strong, uncompromised passwords in production', function () {
    app()->detectEnvironment(fn () => 'production');

    expect(Password::default()->appliedRules())->toMatchArray([
        'min' => 12,
        'mixedCase' => true,
        'letters' => true,
        'numbers' => true,
        'symbols' => true,
        'uncompromised' => true,
    ]);
});

it('falls back to the framework password defaults outside production', function () {
    expect(Password::default()->appliedRules())->toMatchArray([
        'min' => 8,
        'mixedCase' => false,
        'uncompromised' => false,
    ]);
});

it('grants admins every user permission', function (UserPermission $permission) {
    $user = User::factory()->admin()->create();

    expect(Gate::forUser($user)->allows($permission->value))->toBeTrue();
})->with(UserPermission::cases());

it('denies regular users every user permission', function (UserPermission $permission) {
    $user = User::factory()->create();

    expect(Gate::forUser($user)->allows($permission->value))->toBeFalse();
})->with(UserPermission::cases());
