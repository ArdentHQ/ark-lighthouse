<?php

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
