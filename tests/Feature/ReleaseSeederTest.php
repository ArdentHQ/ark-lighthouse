<?php

declare(strict_types=1);

use App\Models\Release;
use Database\Seeders\ReleaseSeeder;

it('should seed a published release', function () {
    $this->seed(ReleaseSeeder::class);

    expect(Release::query()->published()->pluck('version')->all())->toBe(['3.13.0']);
});

it('should publish an existing draft of the seeded version', function () {
    Release::factory()->create(['version' => '3.13.0']);

    $this->seed(ReleaseSeeder::class);

    expect(Release::query()->count())->toBe(1)
        ->and(Release::query()->published()->count())->toBe(1);
});

it('should not seed when a published release exists', function () {
    Release::factory()->published()->create(['version' => '3.6.1']);

    $this->seed(ReleaseSeeder::class);

    expect(Release::query()->pluck('version')->all())->toBe(['3.6.1']);
});
