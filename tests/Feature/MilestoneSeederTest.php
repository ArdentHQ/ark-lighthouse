<?php

declare(strict_types=1);

use App\Models\Milestone;
use Database\Seeders\MilestoneSeeder;
use Illuminate\Support\Facades\Http;

it('should seed upcoming milestones above the chain height', function () {
    fakeBlockRate(height: 30_005_000);

    $this->seed(MilestoneSeeder::class);

    expect(Milestone::query()->orderBy('height')->pluck('height')->all())->toBe([30_020_000, 30_040_000, 30_060_000]);
});

it('should not seed when the chain height is unknown', function () {
    Http::fake(['api.ark.io/*' => Http::response(status: 500)]);

    $this->seed(MilestoneSeeder::class);

    expect(Milestone::query()->count())->toBe(0);
});

it('should not seed when upcoming milestones exist', function () {
    fakeBlockRate(height: 30_005_000);
    Milestone::factory()->create(['height' => 30_010_000]);

    $this->seed(MilestoneSeeder::class);

    expect(Milestone::query()->count())->toBe(1);
});
