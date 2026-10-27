import { cn } from '@/lib/utils';
import type { DelegateStatus } from '@/types';

type DelegateStatusBadgeProperties = {
    status: DelegateStatus;
};

const labels: Record<DelegateStatus, string> = {
    active: 'Active',
    standby: 'Standby',
    resigned: 'Resigned',
};

const styles: Record<
    DelegateStatus,
    { indicator: string; dot: string; label: string }
> = {
    active: {
        indicator: 'border-green-200 bg-green-100',
        dot: 'bg-green-700',
        label: 'border-green-200 text-green-700',
    },
    standby: {
        indicator: 'border-gray-300 bg-gray-200',
        dot: 'bg-gray-700',
        label: 'border-gray-300 text-gray-700',
    },
    resigned: {
        indicator: 'border-gray-300 bg-gray-100',
        dot: 'bg-gray-500',
        label: 'border-gray-300 text-gray-500',
    },
};

export function DelegateStatusBadge({ status }: DelegateStatusBadgeProperties) {
    const style = styles[status];

    return (
        <span className="inline-flex items-stretch">
            <span
                aria-hidden="true"
                className={cn(
                    'flex w-3 items-center justify-center rounded-l border',
                    style.indicator,
                )}
            >
                <span className={cn('size-0.5 rounded-full', style.dot)} />
            </span>
            <span
                className={cn(
                    'rounded-r border-y border-r bg-gray-50 px-1.5 py-0.5 text-xs leading-4 font-semibold whitespace-nowrap',
                    style.label,
                )}
            >
                {labels[status]}
            </span>
        </span>
    );
}
