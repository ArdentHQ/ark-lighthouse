import DoubleCheckIcon from '@/../images/icons/double-check.svg?react';
import { cn } from '@/lib/utils';

type ClaimStepBarProperties = {
    number: number;
    title: string;
    isCompleted?: boolean;
};

/**
 * Collapsed row for a claim step that is either already done or not reached yet.
 */
export function ClaimStepBar({
    number,
    title,
    isCompleted = false,
}: ClaimStepBarProperties) {
    return (
        <div
            className={cn(
                'flex items-center justify-center gap-2 border-t px-6 py-2 text-sm leading-5 font-semibold max-md:-mx-6 md:rounded-xl md:border',
                isCompleted
                    ? 'border-green-100 bg-green-50 text-green-700 dark:border-green-500 dark:bg-green-900 dark:text-green-500'
                    : 'border-gray-300 bg-gray-100 text-gray-500 md:border-gray-200 dark:border-dark-700 dark:bg-transparent dark:text-dark-500 dark:md:border-dark-700',
            )}
        >
            {isCompleted && (
                <DoubleCheckIcon aria-hidden="true" className="size-4" />
            )}
            <span>Step {number}.</span>
            <span>{title}</span>
            {isCompleted && <span className="sr-only">(completed)</span>}
        </div>
    );
}
