import type { ReleaseType } from '@/types';

export const releaseTypeLabels: Record<ReleaseType, string> = {
    regular: 'Regular release',
    network_upgrade: 'Network upgrade',
};
