import { describe, expect, it } from 'vitest';
import { releaseTypeLabels } from '@/lib/releases';

describe('releaseTypeLabels', () => {
    it('labels every release type', () => {
        expect(releaseTypeLabels).toEqual({
            regular: 'Regular release',
            network_upgrade: 'Network upgrade',
        });
    });
});
