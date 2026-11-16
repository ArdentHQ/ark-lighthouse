import StatusWarningIcon from '@/../images/icons/status-warning.svg?react';
import WrenchIcon from '@/../images/icons/wrench.svg?react';
import { releaseTypeLabels } from '@/lib/releases';
import { cn } from '@/lib/utils';
import type { ReleaseType } from '@/types';

type ReleaseTypeBadgeProperties = {
    type: ReleaseType;
    isCompactOnMobile?: boolean;
};

const compactLabels: Record<ReleaseType, string> = {
    network_upgrade: 'Upgrade',
    regular: 'Regular',
};

const styles: Record<ReleaseType, { icon: string; label: string }> = {
    network_upgrade: {
        icon: 'border-yellow-200 bg-yellow-100 dark:border-yellow-800 dark:bg-yellow-800 dark:text-yellow-50',
        label: 'border-yellow-200 bg-gray-50 text-yellow-900 dark:border-yellow-800 dark:bg-transparent dark:text-yellow-800',
    },
    regular: {
        icon: 'border-blue-200 bg-blue-100 text-blue-600 dark:border-dark-blue-700 dark:bg-dark-blue-800 dark:text-dark-blue-400',
        label: 'border-blue-200 bg-blue-50 text-blue-600 dark:border-dark-blue-700 dark:bg-transparent dark:text-dark-blue-400',
    },
};

export function ReleaseTypeBadge({
    type,
    isCompactOnMobile = false,
}: ReleaseTypeBadgeProperties) {
    const Icon = type === 'network_upgrade' ? StatusWarningIcon : WrenchIcon;

    return (
        <span className="flex items-stretch text-xs leading-4 font-semibold whitespace-nowrap text-yellow-900">
            <span
                className={cn(
                    'flex items-center rounded-l border p-1',
                    styles[type].icon,
                )}
            >
                <Icon aria-hidden="true" className="size-3" />
            </span>
            <span
                className={cn(
                    'rounded-r border-y border-r px-2 py-0.5',
                    styles[type].label,
                )}
            >
                {isCompactOnMobile ? (
                    <>
                        <span className="sm:hidden">{compactLabels[type]}</span>
                        <span className="max-sm:hidden">
                            {releaseTypeLabels[type]}
                        </span>
                    </>
                ) : (
                    releaseTypeLabels[type]
                )}
            </span>
        </span>
    );
}
