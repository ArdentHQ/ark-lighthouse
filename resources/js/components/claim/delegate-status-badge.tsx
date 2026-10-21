import statusActive from '@/../images/icons/status-active.svg';
import statusStandby from '@/../images/icons/status-standby.svg';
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

export function DelegateStatusBadge({ status }: DelegateStatusBadgeProperties) {
    const isActive = status === 'active';

    return (
        <span className="flex items-center">
            <img
                src={isActive ? statusActive : statusStandby}
                alt=""
                width={12}
                height={22}
            />
            <span
                className={cn(
                    'rounded-r border-y border-r bg-gray-50 px-1.5 py-0.5 text-xs leading-4 font-semibold',
                    isActive
                        ? 'border-green-200 text-green-700'
                        : 'border-gray-300 text-gray-700',
                )}
            >
                {labels[status]}
            </span>
        </span>
    );
}
