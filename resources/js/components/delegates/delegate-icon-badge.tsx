import DashIcon from '@/../images/icons/dash.svg?react';
import DoubleCheckIcon from '@/../images/icons/double-check.svg?react';
import { cn } from '@/lib/utils';

type DelegateIconBadgeProperties = {
    isPositive: boolean;
    label: string;
};

export function DelegateIconBadge({
    isPositive,
    label,
}: DelegateIconBadgeProperties) {
    const Icon = isPositive ? DoubleCheckIcon : DashIcon;

    return (
        <span
            className={cn(
                'flex size-5.5 items-center justify-center rounded border',
                isPositive
                    ? 'border-green-200 bg-green-100 text-green-700'
                    : 'border-gray-300 text-gray-700',
            )}
        >
            <Icon aria-hidden="true" />
            <span className="sr-only">{label}</span>
        </span>
    );
}
