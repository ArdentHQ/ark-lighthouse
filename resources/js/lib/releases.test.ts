import { describe, expect, it } from 'vitest';
import { releaseTypeLabels, versionFromReleaseUrl } from '@/lib/releases';

describe('releaseTypeLabels', () => {
    it('labels every release type', () => {
        expect(releaseTypeLabels).toEqual({
            regular: 'Regular release',
            network_upgrade: 'Network upgrade',
        });
    });
});

describe('versionFromReleaseUrl', () => {
    it('reads the version from a release tag url', () => {
        expect(
            versionFromReleaseUrl(
                'https://github.com/ArkEcosystem/core/releases/tag/v4.1.2',
            ),
        ).toBe('4.1.2');
        expect(
            versionFromReleaseUrl(
                'https://github.com/ArkEcosystem/core/releases/tag/4.2.0-rc.1',
            ),
        ).toBe('4.2.0-rc.1');
    });

    it('ignores surrounding whitespace', () => {
        expect(
            versionFromReleaseUrl(
                '  https://github.com/ArkEcosystem/core/releases/tag/v4.1.2\n',
            ),
        ).toBe('4.1.2');
    });

    it('returns an empty string for urls that are not release tags', () => {
        expect(
            versionFromReleaseUrl(
                'https://github.com/ArkEcosystem/core/releases',
            ),
        ).toBe('');
        expect(
            versionFromReleaseUrl(
                'https://gitlab.com/ArkEcosystem/core/releases/tag/v4.1.2',
            ),
        ).toBe('');
        expect(versionFromReleaseUrl('')).toBe('');
    });
});
