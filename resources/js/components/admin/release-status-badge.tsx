import CheckIcon from '@/../images/icons/check.svg?react';
import PencilIcon from '@/../images/icons/pencil.svg?react';
import { cn } from '@/lib/utils';
import type { ReleaseStatus } from '@/types';

type ReleaseStatusBadgeProperties = {
    status: ReleaseStatus;
};

const labels: Record<ReleaseStatus, string> = {
    published: 'Published',
    draft: 'Draft',
};

const styles: Record<ReleaseStatus, { icon: string; label: string }> = {
    published: {
        icon: 'border-green-200 bg-green-100 text-green-700 dark:border-green-500 dark:bg-green-900 dark:text-green-500',
        label: 'border-green-200 text-green-700 dark:border-green-500 dark:text-green-500',
    },
    draft: {
        icon: 'border-gray-300 bg-gray-100 text-gray-700 dark:border-dark-700 dark:bg-dark-800 dark:text-dark-200',
        label: 'border-gray-300 text-gray-700 dark:border-dark-700 dark:text-dark-200',
    },
};

export function ReleaseStatusBadge({ status }: ReleaseStatusBadgeProperties) {
    const Icon = status === 'published' ? CheckIcon : PencilIcon;

    return (
        <span className="flex items-stretch text-xs leading-4 font-semibold whitespace-nowrap">
            <span
                className={cn(
                    'flex items-center rounded-l border p-1',
                    styles[status].icon,
                )}
            >
                <Icon aria-hidden="true" className="size-3" />
            </span>
            <span
                className={cn(
                    'rounded-r border-y border-r px-2 py-0.5',
                    styles[status].label,
                )}
            >
                {labels[status]}
            </span>
        </span>
    );
}
