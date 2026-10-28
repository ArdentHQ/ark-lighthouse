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

it('should strip the generated sections from the release notes', function () {
    fakeGitHubRelease('3.6.2', body: "## What's Changed\n* Faster sync by @alice in #12\n\n## New Contributors\n* @bob made their first contribution in #13\n* @carol made their first contribution in #14\n\n**Full Changelog**: https://github.com/ArkEcosystem/core/compare/3.6.1...3.6.2\n");

    expect(GitHubRelease::fromUrl('https://github.com/ArkEcosystem/core/releases/tag/3.6.2')?->changelog)
        ->toBe('* Faster sync by @alice in #12');
});
