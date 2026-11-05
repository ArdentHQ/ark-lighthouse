<?php

use App\Jobs\NotifyDelegatesOfRelease;
use App\Jobs\SendReleaseEmail;
use App\Models\Release;
use App\Models\User;
use ArkEcosystem\Crypto\Helpers;
use ArkEcosystem\Crypto\Identities\PrivateKey;
use ArkEcosystem\Crypto\Utils\Message;
use BitWasp\Buffertools\Buffer;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Queue;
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
 * @return array{publicKey: string, signature: string}
 */
function signArkMessage(string $message, string $privateKey = 'c1d4e5f6a7b8c9d0e1f2a3b4c5d6e7f8a9b0c1d2e3f4a5b6c7d8e9f0a1b2c3d4'): array
{
    $key = PrivateKey::fromHex($privateKey);
    $signature = $key->sign(Buffer::hex(Keccak::hash(Message::MESSAGE_PREFIX.strlen($message).$message, 256)));

    return [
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
    $epoch = $forgedAt - 1_490_101_200;

    Http::fake([
        'api.ark.io/api/blocks/last' => Http::response([
            'data' => ['height' => $height, 'timestamp' => ['epoch' => $epoch, 'unix' => $forgedAt]],
        ]),
        'api.ark.io/api/blocks?limit=1&timestamp.from='.($epoch - 86_400) => Http::response([
            'meta' => ['totalCount' => (int) round(86_400 / $secondsPerBlock)],
        ]),
    ]);
}

/**
 * Fake the ARK API so the block at the given height was forged at the given time.
 */
function fakeForgedBlock(int $height, int $forgedAt): void
{
    Http::fake([
        "api.ark.io/api/blocks/{$height}" => Http::response(['data' => ['height' => $height, 'timestamp' => ['unix' => $forgedAt]]]),
    ]);
}

/**
 * Queue the release emails the way publishing does and return the one for the user.
 */
function queueReleaseEmail(Release $release, User $user): SendReleaseEmail
{
    Queue::fake([SendReleaseEmail::class]);

    new NotifyDelegatesOfRelease($release)->handle();

    return Queue::pushed(SendReleaseEmail::class, fn (SendReleaseEmail $job): bool => $job->user->is($user))->sole();
}

/**
 * Run a queued email the way a worker does, reloading its models first.
 */
function runQueuedEmail(SendReleaseEmail $email): void
{
    unserialize(serialize($email))->handle();
}
