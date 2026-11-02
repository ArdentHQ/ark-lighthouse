import type { ReleaseType } from '@/types';

export const releaseTypeLabels: Record<ReleaseType, string> = {
    regular: 'Regular release',
    network_upgrade: 'Network upgrade',
};

const releaseTagPattern =
    /^https:\/\/github\.com\/[\w.-]+\/[\w.-]+\/releases\/tag\/v?([\w.+-]+)$/;

export function versionFromReleaseUrl(url: string): string {
    return releaseTagPattern.exec(url.trim())?.[1] ?? '';
}
