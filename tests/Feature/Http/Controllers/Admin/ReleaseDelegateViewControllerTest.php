<?php

declare(strict_types=1);

use App\Enums\ReleaseType;
use App\Models\Milestone;
use App\Models\Release;
use App\Models\User;
use Carbon\CarbonImmutable;
use Illuminate\Http\Client\Factory;
use Illuminate\Support\Facades\Http;

beforeEach(fn () => fakeBlockRate(height: 30_000_000, forgedAt: 1_800_000_000, secondsPerBlock: 8.0));

it('should show a published release as delegates see it', function () {
    $release = Release::factory()->published()->create([
        'version' => '3.6.2',
        'title' => 'Block serialisation v3',
        'type' => ReleaseType::NetworkUpgrade,
        'github_url' => 'https://github.com/ArkEcosystem/core/releases/tag/3.6.2',
        'notes' => 'Upgrade **before** the milestone.',
        'changelog' => "- Faster sync\n\n<script>alert(1)</script>",
    ]);

    $this->actingAs(User::factory()->admin()->create())
        ->getJson(route('admin.releases.delegate-view', $release))
        ->assertOk()
        ->assertJsonPath('release', [
            'version' => '3.6.2',
            'title' => 'Block serialisation v3',
            'type' => 'network_upgrade',
            'githubUrl' => 'https://github.com/ArkEcosystem/core/releases/tag/3.6.2',
        ])
        ->assertJsonPath('preview.notes', "<p>Upgrade <strong>before</strong> the milestone.</p>\n")
        ->assertJsonPath('preview.changelog', "<ul>\n<li>Faster sync</li>\n</ul>\n\n")
        ->assertJsonPath('preview.activation', null)
        ->assertJsonPath('preview.email', fn (string $email): bool => str_contains($email, 'Block serialisation v3'));
});

it('should estimate the activation of the earliest linked milestone', function () {
    Milestone::factory()->create(['height' => 30_000_800]);
    Milestone::factory()->create(['height' => 30_002_000]);
    $release = Release::factory()->published()->create();
    $release->milestones()->attach([30_002_000, 30_000_800]);

    $this->actingAs(User::factory()->admin()->create())
        ->getJson(route('admin.releases.delegate-view', $release))
        ->assertOk()
        ->assertJsonPath('preview.activation', [
            'height' => 30_000_800,
            'activatesAt' => CarbonImmutable::createFromTimestampUTC(1_800_006_400)->toIso8601String(),
        ]);
});

it('should flag the activation as unavailable when the network cannot be reached', function () {
    Http::swap(new Factory);
    Http::fake(['api.ark.io/*' => Http::response(status: 500)]);
    Milestone::factory()->create(['height' => 30_000_800]);
    $release = Release::factory()->published()->create();
    $release->milestones()->attach(30_000_800);

    $this->actingAs(User::factory()->admin()->create())
        ->getJson(route('admin.releases.delegate-view', $release))
        ->assertOk()
        ->assertJsonPath('preview.activation', null)
        ->assertJsonPath('preview.isActivationUnavailable', true);
});

it('should not show a draft', function () {
    $release = Release::factory()->create();

    $this->actingAs(User::factory()->admin()->create())
        ->getJson(route('admin.releases.delegate-view', $release))
        ->assertNotFound();
});

it('should forbid users without admin access', function () {
    $release = Release::factory()->published()->create();

    $this->actingAs(User::factory()->create())
        ->getJson(route('admin.releases.delegate-view', $release))
        ->assertForbidden();
});
