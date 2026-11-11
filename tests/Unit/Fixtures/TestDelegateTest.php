<?php

declare(strict_types=1);

use App\Networks\Network;
use Tests\Fixtures\TestDelegate;

it('derives the public key of each delegate from its passphrase', function (TestDelegate $delegate) {
    expect(signArkMessage('', $delegate)['publicKey'])->toBe($delegate->publicKey());
})->with(TestDelegate::cases());

it('gives each delegate an address in the network format', function (TestDelegate $delegate) {
    expect(app(Network::class)->address()->matches($delegate->address()))->toBeTrue();
})->with(TestDelegate::cases());

it('leaves out the username when asked for an unnamed delegate', function () {
    expect(TestDelegate::Alpha->attributes(withUsername: false))->toBe([
        'username' => null,
        'address' => TestDelegate::Alpha->address(),
        'public_key' => TestDelegate::Alpha->publicKey(),
    ]);
});
