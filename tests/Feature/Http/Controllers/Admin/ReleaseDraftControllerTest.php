<?php

declare(strict_types=1);

use App\Enums\ReleaseType;
use App\Models\Milestone;
use App\Models\Release;
use App\Models\User;
use Illuminate\Support\Facades\Http;

function draftPayload(array $overrides = []): array
{
    return [
        'github_url' => '',
        'version' => '3.7.0',
        'title' => '',
        'type' => ReleaseType::NetworkUpgrade->value,
        'notes' => '',
        'notify_delegates' => true,
        'milestone_heights' => [],
        ...$overrides,
    ];
}

it('should save a draft with only a version', function () {
    Http::preventStrayRequests();

    $this->actingAs(User::factory()->admin()->create())
        ->post(route('admin.releases.drafts.store'), draftPayload())
        ->assertRedirect(route('admin.releases'))
        ->assertSessionHasNoErrors();

    expect(Release::sole())
        ->version->toBe('3.7.0')
        ->title->toBeNull()
        ->github_url->toBeNull()
        ->type->toBe(ReleaseType::NetworkUpgrade)
        ->notes->toBeNull()
        ->changelog->toBeNull()
        ->published_at->toBeNull();
});

it('should save the details filled in on a draft', function () {
    Milestone::factory()->create(['height' => 30_000_800]);

    $this->actingAs(User::factory()->admin()->create())
        ->post(route('admin.releases.drafts.store'), draftPayload([
            'github_url' => 'https://github.com/ArkEcosystem/core/releases/tag/3.7.0',
            'title' => 'Block serialisation v3',
            'notes' => 'Upgrade before the milestone.',
            'notify_delegates' => false,
            'milestone_heights' => [30_000_800],
        ]))
        ->assertSessionHasNoErrors();

    expect(Release::sole())
        ->github_url->toBe('https://github.com/ArkEcosystem/core/releases/tag/3.7.0')
        ->title->toBe('Block serialisation v3')
        ->notes->toBe('Upgrade before the milestone.')
        ->notify_delegates->toBeFalse()
        ->published_at->toBeNull()
        ->and(Release::sole()->milestones()->pluck('height')->all())->toBe([30_000_800]);
});

it('should reject invalid draft details', function (array $overrides, string $field) {
    $this->actingAs(User::factory()->admin()->create())
        ->post(route('admin.releases.drafts.store'), draftPayload($overrides))
        ->assertSessionHasErrors($field);

    expect(Release::count())->toBe(0);
})->with([
    'missing version' => [['version' => ''], 'version'],
    'malformed version' => [['version' => 'v3'], 'version'],
    'non-release github url' => [['github_url' => 'https://github.com/ArkEcosystem/core'], 'github_url'],
    'release from another repository' => [['github_url' => 'https://github.com/someone/core/releases/tag/3.7.0'], 'github_url'],
    'unknown milestone' => [['milestone_heights' => [30_000_800]], 'milestone_heights.0'],
]);

it('should reject a milestone another release is linked to', function () {
    Milestone::factory()->create(['height' => 30_000_800]);
    Release::factory()->create()->milestones()->attach(30_000_800);

    $this->actingAs(User::factory()->admin()->create())
        ->post(route('admin.releases.drafts.store'), draftPayload(['version' => '3.8.0', 'milestone_heights' => [30_000_800]]))
        ->assertSessionHasErrors(['milestone_heights.0' => 'This milestone is no longer available']);
});

it('should reject a milestone removed from the milestones file', function () {
    Milestone::factory()->removed()->create(['height' => 30_000_800]);

    $this->actingAs(User::factory()->admin()->create())
        ->post(route('admin.releases.drafts.store'), draftPayload(['milestone_heights' => [30_000_800]]))
        ->assertSessionHasErrors('milestone_heights.0');

    expect(Release::count())->toBe(0);
});

it('should reject a draft for a version that already exists', function () {
    Release::factory()->create(['version' => '3.7.0']);

    $this->actingAs(User::factory()->admin()->create())
        ->post(route('admin.releases.drafts.store'), draftPayload())
        ->assertSessionHasErrors(['version' => 'A release with this version already exists']);
});

it('should forbid users without admin access from saving drafts', function () {
    $this->actingAs(User::factory()->create())
        ->post(route('admin.releases.drafts.store'), draftPayload())
        ->assertForbidden();

    expect(Release::count())->toBe(0);
});

it('should update a draft and its milestones', function () {
    Milestone::factory()->create(['height' => 30_000_800]);
    Milestone::factory()->create(['height' => 30_002_000]);
    $release = Release::factory()->create(['version' => '3.7.0']);
    $release->milestones()->attach(30_000_800);

    $this->actingAs(User::factory()->admin()->create())
        ->put(route('admin.releases.drafts.update', $release), draftPayload([
            'title' => 'Block serialisation v3',
            'milestone_heights' => [30_000_800, 30_002_000],
        ]))
        ->assertRedirect(route('admin.releases'))
        ->assertSessionHasNoErrors();

    expect($release->refresh())
        ->title->toBe('Block serialisation v3')
        ->published_at->toBeNull()
        ->and($release->milestones()->pluck('height')->sort()->values()->all())->toBe([30_000_800, 30_002_000]);
});

it('should not save a published release as a draft', function () {
    $release = Release::factory()->published()->create(['version' => '3.7.0']);

    $this->actingAs(User::factory()->admin()->create())
        ->put(route('admin.releases.drafts.update', $release), draftPayload())
        ->assertConflict();

    expect($release->refresh()->published_at)->not->toBeNull();
});

it('should forbid users without admin access from updating drafts', function () {
    $release = Release::factory()->create(['version' => '3.7.0']);

    $this->actingAs(User::factory()->create())
        ->put(route('admin.releases.drafts.update', $release), draftPayload(['title' => 'Changed']))
        ->assertForbidden();

    expect($release->refresh()->title)->not->toBe('Changed');
});
