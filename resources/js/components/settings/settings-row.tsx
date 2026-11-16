import type { ReactNode } from 'react';
import { cn } from '@/lib/utils';

type SettingsRowBadgeVariant = 'success' | 'warning';

type SettingsRowProperties = {
    title: string;
    description: ReactNode;
    badge?: { label: string; variant: SettingsRowBadgeVariant };
    action: ReactNode;
};

const BADGE_CLASS_NAMES: Record<SettingsRowBadgeVariant, string> = {
    success:
        'border-green-200 bg-green-100 text-green-700 dark:border-green-500 dark:bg-green-900 dark:text-green-500',
    warning:
        'border-yellow-200 bg-yellow-100 text-yellow-900 dark:border-yellow-800 dark:bg-transparent dark:text-yellow-800',
};

/**
 * A setting with its current state on the left and the action that changes it on the right.
 */
export function SettingsRow({
    title,
    description,
    badge,
    action,
}: SettingsRowProperties) {
    return (
        <div className="flex flex-col gap-3 sm:flex-row sm:items-end sm:justify-between md:gap-40.5">
            <div className="flex flex-col gap-0.5 sm:max-w-85 md:max-w-none">
                <p className="flex items-center gap-2 text-sm leading-5 font-semibold text-gray-900 sm:text-base sm:leading-6 dark:text-dark-50">
                    {title}
                    {badge && (
                        <span
                            className={cn(
                                'rounded border px-1.5 py-0.5 text-xs leading-4 font-semibold',
                                BADGE_CLASS_NAMES[badge.variant],
                            )}
                        >
                            {badge.label}
                        </span>
                    )}
                </p>
                <p className="text-xs leading-4 text-gray-700 sm:text-sm sm:leading-5 dark:text-dark-200">
                    {description}
                </p>
            </div>
            <div className="shrink-0 max-sm:*:w-full">{action}</div>
        </div>
    );
}
