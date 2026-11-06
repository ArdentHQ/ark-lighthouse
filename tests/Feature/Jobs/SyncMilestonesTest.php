<?php

declare(strict_types=1);

use App\Jobs\SyncMilestones;
use App\Models\Milestone;
use Illuminate\Console\Scheduling\Event;
use Illuminate\Console\Scheduling\Schedule;
use Illuminate\Http\Client\RequestException;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Sleep;

const MILESTONES_URL = 'https://raw.githubusercontent.com/ArkEcosystem/typescript-crypto-networks/master/src/mainnet/milestones.json';

/**
 * @param  list<array<string, mixed>>|string  $body
 */
function fakeMilestones(array|string $body, int $status = 200): void
{
    Http::preventStrayRequests();
    Http::fake([MILESTONES_URL => Http::response($body, $status)]);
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

it('should remove milestones that are no longer in the file', function () {
    $kept = Milestone::factory()->create(['height' => 1]);
    $removed = Milestone::factory()->create(['height' => 999]);

    fakeMilestones([['height' => 1, 'reward' => 0]]);

    SyncMilestones::dispatchSync();

    $this->assertModelExists($kept);
    $this->assertModelMissing($removed);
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
