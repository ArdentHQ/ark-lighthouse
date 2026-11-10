<?php

declare(strict_types=1);

use App\Data\NetworkConfiguration;

it('should read the active set under the name the network reports it with', function (array $constants, int $expected) {
    expect(NetworkConfiguration::activeSetSize(['constants' => $constants]))->toBe($expected);
})->with([
    'core' => [['activeDelegates' => 51], 51],
    'round validators' => [['roundValidators' => 53], 53],
    'active validators' => [['activeValidators' => 33], 33],
]);

it('should report no active set when the node leaves it out', function () {
    expect(NetworkConfiguration::activeSetSize(['constants' => []]))->toBeNull()
        ->and(NetworkConfiguration::activeSetSize([]))->toBeNull()
        ->and(NetworkConfiguration::activeSetSize(['constants' => ['activeDelegates' => 0]]))->toBeNull();
});

it('should ask the node for its validator list under the configured path', function () {
    expect(NetworkConfiguration::validatorsEndpoint())->toBe('delegates');

    config()->set('services.ark.validators_endpoint', '/validators/');

    expect(NetworkConfiguration::validatorsEndpoint())->toBe('validators');
});

it('should read a validator name under either spelling', function () {
    expect(NetworkConfiguration::name(['username' => 'alpha']))->toBe('alpha')
        ->and(NetworkConfiguration::name(['attributes' => ['username' => 'genesis_31']]))->toBe('genesis_31')
        ->and(NetworkConfiguration::name(['username' => '']))->toBeNull()
        ->and(NetworkConfiguration::name(['username' => '  ']))->toBeNull()
        ->and(NetworkConfiguration::name([]))->toBeNull();
});

it('should read a validator rank under either spelling', function () {
    expect(NetworkConfiguration::rank(['rank' => 4]))->toBe(4)
        ->and(NetworkConfiguration::rank(['attributes' => ['validatorRank' => 7]]))->toBe(7)
        ->and(NetworkConfiguration::rank(['attributes' => 'not-a-list']))->toBeNull()
        ->and(NetworkConfiguration::rank([]))->toBeNull();
});

it('should read whether a validator resigned under either spelling', function () {
    expect(NetworkConfiguration::hasResigned(['isResigned' => true]))->toBeTrue()
        ->and(NetworkConfiguration::hasResigned(['attributes' => ['validatorResigned' => true]]))->toBeTrue()
        ->and(NetworkConfiguration::hasResigned([]))->toBeFalse();
});

it('should read a block height under either name', function () {
    expect(NetworkConfiguration::blockHeight(['height' => 120]))->toBe(120)
        ->and(NetworkConfiguration::blockHeight(['number' => 120]))->toBe(120)
        ->and(NetworkConfiguration::blockHeight([]))->toBeNull();
});

it('should read the unix time a block was forged in either representation', function () {
    expect(NetworkConfiguration::blockTimestamp(['timestamp' => ['epoch' => 300_000_000, 'unix' => 1_790_101_200]]))
        ->toBe(1_790_101_200)
        ->and(NetworkConfiguration::blockTimestamp(['timestamp' => '1790101200480']))->toBe(1_790_101_200)
        ->and(NetworkConfiguration::blockTimestamp([]))->toBeNull();
});

it('should count block time in the unit the network uses', function () {
    $core = ['timestamp' => ['epoch' => 300_000_000, 'unix' => 1_790_101_200]];
    $milliseconds = ['timestamp' => '1790101200480'];

    expect(NetworkConfiguration::chainUnitsPerSecond($core))->toBe(1)
        ->and(NetworkConfiguration::chainUnitsPerSecond($milliseconds))->toBe(1000)
        ->and(NetworkConfiguration::chainTimestamp($core))->toBe(300_000_000)
        ->and(NetworkConfiguration::chainTimestamp($milliseconds))->toBe(1_790_101_200_480);
});

it('should read the public key of the delegate that forged a block', function () {
    expect(NetworkConfiguration::blockGenerator(['generator' => ['publicKey' => '02abc']]))->toBe('02abc')
        ->and(NetworkConfiguration::blockGenerator(['generator' => []]))->toBeNull()
        ->and(NetworkConfiguration::blockGenerator([]))->toBeNull();
});
