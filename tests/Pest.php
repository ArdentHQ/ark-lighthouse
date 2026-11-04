<?php

use ArkEcosystem\Crypto\Helpers;
use ArkEcosystem\Crypto\Identities\Address;
use ArkEcosystem\Crypto\Identities\PrivateKey;
use ArkEcosystem\Crypto\Utils\Message;
use BitWasp\Buffertools\Buffer;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Http;
use kornrunner\Keccak;
use Tests\TestCase;

pest()->extend(TestCase::class)
    ->use(RefreshDatabase::class)
    ->in('Feature');

/**
 * Sign a message the way Mainsail and ARK Vault do: an Ethereum style
 * `personal_sign` signature (`r`, `s` and `v` as hex) over the Keccak-256 hash
 * of the prefixed message.
 *
 * @return array{address: string, publicKey: string, signature: string}
 */
function signArkMessage(string $message, string $privateKey = 'c1d4e5f6a7b8c9d0e1f2a3b4c5d6e7f8a9b0c1d2e3f4a5b6c7d8e9f0a1b2c3d4'): array
{
    $key = PrivateKey::fromHex($privateKey);
    $signature = $key->sign(Buffer::hex(Keccak::hash(Message::MESSAGE_PREFIX.strlen($message).$message, 256)));

    return [
        'address' => Address::fromPrivateKey($key),
        'publicKey' => $key->publicKey,
        'signature' => Helpers::gmpToHex($signature->getR())
            .Helpers::gmpToHex($signature->getS())
            .dechex($signature->getRecoveryId() + 27),
    ];
}

/**
 * Fake the GitHub API so any release tag lookup returns the given release.
 */
function fakeGitHubRelease(string $tag, ?string $name = null, string $body = ''): void
{
    Http::preventStrayRequests();
    Http::fake([
        'api.github.com/repos/*/releases/tags/*' => Http::response([
            'tag_name' => $tag,
            'name' => $name ?? "Core {$tag}",
            'body' => $body,
        ]),
    ]);
}

/**
 * Fake the ARK API so the chain is at the given height and the past day of
 * blocks took the given number of seconds per block.
 */
function fakeBlockRate(int $height = 30_000_000, int $forgedAt = 1_800_000_000, float $secondsPerBlock = 8.0): void
{
    Http::fake([
        'api.ark.io/api/blocks/last' => Http::response(['data' => ['height' => $height, 'timestamp' => ['unix' => $forgedAt]]]),
        'api.ark.io/api/blocks/'.($height - 10_800) => Http::response([
            'data' => ['timestamp' => ['unix' => $forgedAt - (int) round(10_800 * $secondsPerBlock)]],
        ]),
    ]);
}
