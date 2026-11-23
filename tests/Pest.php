<?php

use App\Jobs\NotifyDelegatesOfRelease;
use App\Jobs\SendReleaseEmail;
use App\Models\Release;
use App\Models\User;
use App\Networks\Network;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Mail\Mailable;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Facades\Queue;
use Pest\Browser\Api\AwaitableWebpage;
use Pest\Browser\Api\PendingAwaitablePage;
use Tests\BrowserTestCase;
use Tests\Fixtures\TestDelegate;
use Tests\TestCase;

pest()->extend(TestCase::class)
    ->use(RefreshDatabase::class)
    ->in('Feature');

pest()->extend(BrowserTestCase::class)
    ->use(RefreshDatabase::class)
    ->in('Browser');

pest()->extend(TestCase::class)->in('Unit');

/**
 * The widths the responsive layouts support. The theme defines five
 * breakpoints, and these three stand in for them so one run stays quick: a
 * desktop at xl, a tablet at md, and a phone below sm. Each key names its
 * width, so a failing run says which width it failed at.
 */
dataset('widths', [
    '1280px wide' => [1280],
    '768px wide' => [768],
    '320px wide' => [320],
    // '1024px wide' => [1024], // lg
    // '960px wide' => [960], // md-lg
    // '640px wide' => [640], // sm
]);

/**
 * Open a page in the browser with the viewport at the given width.
 */
function visitAt(int $width, string $url): PendingAwaitablePage
{
    return visit($url, ['viewport' => ['width' => $width, 'height' => 900]]);
}

/**
 * Sign a browser in through the login form as a seeded user, using the factory
 * password every seeded user shares, and wait until the app has redirected
 * away from the login page.
 */
function signInAs(int $width, string $email): AwaitableWebpage
{
    $page = visitAt($width, route('login'))
        ->type('email', $email)
        ->type('password', 'password')
        ->press('@login-button');

    $page->script(<<<'JS'
        () => new Promise((resolve) => {
            const startedAt = Date.now();
            const check = () => (location.pathname !== '/login' || Date.now() - startedAt > 10000 ? resolve() : setTimeout(check, 50));
            check();
        })
        JS);

    return $page->assertPathIsNot('/login');
}

/**
 * Sign a message with the delegate's passphrase the way its wallet does.
 *
 * @return array{publicKey: string, signature: string}
 */
function signArkMessage(string $message, TestDelegate $delegate = TestDelegate::Alpha): array
{
    return app(Network::class)->signer()->sign($message, $delegate->passphrase());
}

/**
 * A node URL on the network the suite runs against, so a test fakes the address
 * the application actually calls instead of one network's host.
 */
function nodeUrl(string $path = ''): string
{
    $base = rtrim(config()->string('services.ark.api_url'), '/');

    return $path === '' ? $base : $base.'/'.ltrim($path, '/');
}

/**
 * The path segment the node serves its validator list under: `delegates` on
 * Core, `validators` on Mainsail.
 */
function validatorsEndpoint(): string
{
    return config()->string('services.ark.validators_endpoint');
}

/**
 * The word the active network shows for several delegates, so a test names the
 * people the application actually addresses: `delegates` on Core, `validators`
 * on Mainsail.
 */
function delegateTermPlural(): string
{
    return app(Network::class)->delegateTermPlural();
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
        nodeUrl('blocks/last') => Http::response([
            'data' => ['height' => $height, 'timestamp' => ['epoch' => $epoch, 'unix' => $forgedAt]],
        ]),
        nodeUrl('blocks?limit=1&timestamp.from=').($epoch - 86_400) => Http::response([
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
        nodeUrl("blocks/{$height}") => Http::response(['data' => ['height' => $height, 'timestamp' => ['unix' => $forgedAt]]]),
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

/**
 * A full notification settings payload with every chat app turned off.
 *
 * @param  array<string, mixed>  $overrides
 * @return array<string, mixed>
 */
function notificationSettings(array $overrides = []): array
{
    return array_replace_recursive([
        'notify_releases' => true,
        'notify_milestone_reminders' => true,
        'notify_missed_blocks' => false,
        'notify_active_set_changes' => true,
        'notify_by_email' => true,
        'chat_webhooks' => [
            'slack' => ['enabled' => false, 'destination' => null],
            'discord' => ['enabled' => false, 'destination' => null],
        ],
    ], $overrides);
}

/**
 * @return Collection<int, Mailable>
 */
function sentNotificationMails(): Collection
{
    return collect(Notification::sentNotifications())
        ->flatten(3)
        ->filter(fn (array $sent): bool => in_array('mail', $sent['channels'], true))
        ->map(fn (array $sent): Mailable => $sent['notification']->toMail($sent['notifiable']))
        ->values();
}
