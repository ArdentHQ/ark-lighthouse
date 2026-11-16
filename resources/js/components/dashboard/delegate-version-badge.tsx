import CheckIcon from '@/../images/icons/check.svg?react';
import StatusWarningIcon from '@/../images/icons/status-warning.svg?react';
import { cn } from '@/lib/utils';

type DelegateVersionBadgeProperties = {
    version: string | null;
    latestVersion: string | null;
};

export function DelegateVersionBadge({
    version,
    latestVersion,
}: DelegateVersionBadgeProperties) {
    const isLatest = version !== null && version === latestVersion;
    const Icon = isLatest ? CheckIcon : StatusWarningIcon;

    return (
        <span className="inline-flex items-stretch text-xs leading-4 font-semibold whitespace-nowrap">
            <span
                className={cn(
                    'flex items-center rounded-l border p-1',
                    isLatest
                        ? 'border-green-200 bg-green-100 text-green-700 dark:border-green-500 dark:bg-green-900 dark:text-green-500'
                        : 'border-yellow-200 bg-yellow-100 text-yellow-900 dark:border-yellow-800 dark:bg-yellow-800 dark:text-yellow-50',
                )}
            >
                <Icon aria-hidden="true" className="size-3" />
            </span>
            <span
                className={cn(
                    'rounded-r border-y border-r px-2 py-0.5',
                    isLatest
                        ? 'border-green-200 bg-white text-green-700 dark:border-green-500 dark:bg-transparent dark:text-green-500'
                        : 'border-yellow-200 bg-gray-50 text-gray-700 dark:border-yellow-800 dark:bg-dark-900 dark:text-dark-200',
                )}
            >
                {version === null ? 'N/A' : isLatest ? `v${version}` : version}
                {!isLatest && <span className="sr-only">, not the latest</span>}
            </span>
        </span>
    );
}
