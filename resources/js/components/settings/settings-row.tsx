import type { ReactNode } from 'react';
import { cn } from '@/lib/utils';

type SettingsRowBadgeVariant = 'success' | 'warning';

type SettingsRowProperties = {
    title: string;
    description: ReactNode;
    badge?: { label: string; variant: SettingsRowBadgeVariant };
    action: ReactNode;
    className?: string;
};

const BADGE_CLASS_NAMES: Record<SettingsRowBadgeVariant, string> = {
    success: 'border-green-200 bg-green-100 text-green-700',
    warning: 'border-yellow-200 bg-yellow-100 text-yellow-900',
};

/**
 * A setting with its current state on the left and the action that changes it on the right.
 */
export function SettingsRow({
    title,
    description,
    badge,
    action,
    className,
}: SettingsRowProperties) {
    return (
        <div
            className={cn(
                'flex flex-col gap-3 sm:flex-row sm:items-end sm:justify-between sm:gap-40.5',
                className,
            )}
        >
            <div className="flex flex-col gap-0.5">
                <p className="flex items-center gap-2 text-base leading-6 font-semibold text-gray-900">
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
                <p className="text-sm leading-5 text-gray-700">{description}</p>
            </div>
            <div className="shrink-0">{action}</div>
        </div>
    );
}
