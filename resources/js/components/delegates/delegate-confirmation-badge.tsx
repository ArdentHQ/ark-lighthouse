import CheckIcon from '@/../images/icons/check.svg?react';
import { cn } from '@/lib/utils';

type DelegateConfirmationBadgeProperties = {
    isConfirmed: boolean;
    className?: string;
};

export function DelegateConfirmationBadge({
    isConfirmed,
    className,
}: DelegateConfirmationBadgeProperties) {
    if (!isConfirmed) {
        return (
            <span
                className={cn(
                    'inline-flex w-25.75 justify-center rounded border border-gray-300 px-2 py-0.5 text-xs leading-4 font-semibold whitespace-nowrap text-gray-500 dark:border-dark-700 dark:text-dark-500',
                    className,
                )}
            >
                Pending
            </span>
        );
    }

    return (
        <span className={cn('inline-flex w-25.75 items-stretch', className)}>
            <span className="flex items-center rounded-l border border-green-200 bg-green-100 p-1 text-green-700 dark:border-green-500 dark:bg-green-900 dark:text-green-500">
                <CheckIcon aria-hidden="true" className="size-3" />
            </span>
            <span className="flex-1 rounded-r border-y border-r border-green-200 px-2.25 py-0.5 text-center text-xs leading-4 font-semibold whitespace-nowrap text-green-700 dark:border-green-500 dark:text-green-500">
                Confirmed
            </span>
        </span>
    );
}
