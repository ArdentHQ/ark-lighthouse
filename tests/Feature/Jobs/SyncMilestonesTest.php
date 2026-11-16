<?php

declare(strict_types=1);

use App\Jobs\SyncMilestones;
use App\Models\Milestone;
use App\Models\Release;
use Illuminate\Console\Scheduling\Event;
use Illuminate\Console\Scheduling\Schedule;
use Illuminate\Http\Client\Request;
use Illuminate\Http\Client\RequestException;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Sleep;

/**
 * The milestones document for the network the suite runs against.
 */
function milestonesUrl(): string
{
    return config()->string('services.ark.milestones_url');
}

/**
 * @param  list<array<string, mixed>>|string  $body
 */
function fakeMilestones(array|string $body, int $status = 200): void
{
    Http::preventStrayRequests();
    Http::fake([milestonesUrl() => Http::response($body, $status)]);
}

it('should store every milestone keyed by height', function () {
    fakeMilestones([
        ['height' => 1, 'reward' => 0, 'activeDelegates' => 51],
        ['height' => 75600, 'reward' => 200000000],
    ]);

    SyncMilestones::dispatchSync();

    expect(Milestone::count())->toBe(2);
    expect(Milestone::firstWhere('height', 1)->settings)->toBe(['reward' => 0, 'activeDelegates' => 51]);
    expect(Milestone::firstWhere('height', 75600)->settings)->toBe(['reward' => 200000000]);
});

it('should update milestones whose settings changed', function () {
    $milestone = Milestone::factory()->create(['height' => 75600, 'settings' => ['reward' => 100]]);

    fakeMilestones([['height' => 75600, 'reward' => 200000000, 'aip11' => true]]);

    SyncMilestones::dispatchSync();

    expect(Milestone::count())->toBe(1);
    expect($milestone->fresh()->settings)->toBe(['reward' => 200000000, 'aip11' => true]);
});

it('should remove milestones that are no longer in the file', function (Closure $link) {
    $kept = Milestone::factory()->create(['height' => 1]);
    $removed = Milestone::factory()->create(['height' => 999]);
    $link($removed);

    fakeMilestones([['height' => 1, 'reward' => 0]]);

    SyncMilestones::dispatchSync();

    $this->assertModelExists($kept);
    $this->assertModelMissing($removed);
})->with([
    'unassigned' => [fn () => fn (Milestone $milestone) => null],
    'assigned to a draft' => [fn () => fn (Milestone $milestone) => Release::factory()->create()->milestones()->attach($milestone->height)],
]);

it('should keep and flag a missing milestone assigned to a published release', function () {
    $this->freezeSecond();
    $milestone = Milestone::factory()->create(['height' => 999]);
    Release::factory()->published()->create()->milestones()->attach(999);

    fakeMilestones([['height' => 1, 'reward' => 0]]);

    SyncMilestones::dispatchSync();

    expect($milestone->fresh()->removed_at?->toIso8601String())->toBe(now()->toIso8601String());
});

it('should log missing milestones assigned to a published release', function () {
    Log::spy();
    Milestone::factory()->create(['height' => 999]);
    Release::factory()->published()->create()->milestones()->attach(999);

    fakeMilestones([['height' => 1, 'reward' => 0]]);

    SyncMilestones::dispatchSync();

    Log::shouldHaveReceived('warning')->once()->with('Milestones assigned to a published release were removed from the milestones file', ['heights' => [999]]);
});

it('should not log a milestone again once it is flagged', function () {
    Log::spy();
    Milestone::factory()->removed()->create(['height' => 999]);
    Release::factory()->published()->create()->milestones()->attach(999);

    fakeMilestones([['height' => 1, 'reward' => 0]]);

    SyncMilestones::dispatchSync();

    Log::shouldNotHaveReceived('warning');
});

it('should keep the time a milestone was first found missing', function () {
    $milestone = Milestone::factory()->create(['height' => 999, 'removed_at' => now()->subDay()]);
    Release::factory()->published()->create()->milestones()->attach(999);
    $removedAt = $milestone->removed_at;

    fakeMilestones([['height' => 1, 'reward' => 0]]);

    SyncMilestones::dispatchSync();

    expect($milestone->fresh()->removed_at?->toIso8601String())->toBe($removedAt?->toIso8601String());
});

it('should clear the flag when a missing milestone returns to the file', function () {
    $milestone = Milestone::factory()->removed()->create(['height' => 999]);
    Release::factory()->published()->create()->milestones()->attach(999);

    fakeMilestones([['height' => 999, 'reward' => 0]]);

    SyncMilestones::dispatchSync();

    expect($milestone->fresh()->removed_at)->toBeNull();
});

it('should store a height once when the file repeats it', function () {
    fakeMilestones([
        ['height' => 1, 'reward' => 0],
        ['height' => 1, 'reward' => 100],
    ]);

    SyncMilestones::dispatchSync();

    expect(Milestone::count())->toBe(1);
    expect(Milestone::firstWhere('height', 1)->settings)->toBe(['reward' => 100]);
});

it('should read the milestones out of a network configuration file', function () {
    fakeMilestones([
        'network' => ['chainId' => 11812],
        'milestones' => [
            ['height' => 22763438, 'roundValidators' => 0],
            ['height' => 22839038, 'roundValidators' => 53],
        ],
    ]);

    SyncMilestones::dispatchSync();

    expect(Milestone::query()->pluck('height')->all())->toBe([22763438, 22839038])
        ->and(Milestone::firstWhere('height', 22839038)->settings)->toBe(['roundValidators' => 53]);
});

it('should authenticate with the GitHub token when the file is hosted on GitHub', function (string $url) {
    config([
        'services.ark.milestones_url' => $url,
        'services.github.token' => 'github-token',
    ]);

    fakeMilestones([['height' => 1, 'reward' => 0]]);

    SyncMilestones::dispatchSync();

    Http::assertSent(fn (Request $request): bool => $request->hasHeader('Authorization', 'Bearer github-token'));
})->with([
    'raw file' => ['https://raw.githubusercontent.com/org/repo/main/milestones.json'],
    'contents api' => ['https://api.github.com/repos/org/repo/contents/milestones.json'],
]);

it('should not send the GitHub token to other hosts', function () {
    config([
        'services.ark.milestones_url' => 'https://example.com/milestones.json',
        'services.github.token' => 'github-token',
    ]);

    fakeMilestones([['height' => 1, 'reward' => 0]]);

    SyncMilestones::dispatchSync();

    Http::assertSent(fn (Request $request): bool => ! $request->hasHeader('Authorization'));
});

it('should keep stored milestones when the file fails to load', function () {
    $milestone = Milestone::factory()->create();

    Sleep::fake();
    fakeMilestones([], status: 500);

    expect(fn () => SyncMilestones::dispatchSync())->toThrow(RequestException::class);

    $this->assertModelExists($milestone);
});

it('should keep stored milestones when the file is empty or malformed', function (array|string $body) {
    $milestone = Milestone::factory()->create();

    fakeMilestones($body);

    expect(fn () => SyncMilestones::dispatchSync())->toThrow(UnexpectedValueException::class);

    $this->assertModelExists($milestone);
})->with([
    'empty list' => [[]],
    'not json' => ['not json'],
    'missing height' => [[['reward' => 0]]],
]);

it('should be scheduled to run daily', function () {
    $event = collect(app(Schedule::class)->events())
        ->first(fn (Event $event): bool => $event->description === SyncMilestones::class);

    expect($event?->expression)->toBe('0 0 * * *');
});
