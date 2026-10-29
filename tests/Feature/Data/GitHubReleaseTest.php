<?php

declare(strict_types=1);

use App\Data\GitHubRelease;
use Illuminate\Support\Facades\Http;

it('should not look up URLs that are not GitHub release pages', function () {
    Http::preventStrayRequests();
    Http::fake();

    expect(GitHubRelease::fromUrl('https://github.com/ArkEcosystem/core'))->toBeNull();

    Http::assertNothingSent();
});
