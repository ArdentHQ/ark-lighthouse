import { DelegateClaimBadge } from '@/components/delegates/delegate-claim-badge';
import { DelegateConfirmationBadge } from '@/components/delegates/delegate-confirmation-badge';
import { DelegateIconBadge } from '@/components/delegates/delegate-icon-badge';
import {
    DelegateName,
    delegateName,
} from '@/components/delegates/delegate-name';
import { DelegateNotificationBadge } from '@/components/delegates/delegate-notification-badge';
import { DelegateRowSeparator } from '@/components/delegates/delegate-row-separator';
import { DelegateStatusBadge } from '@/components/delegates/delegate-status-badge';
import { DelegateViewButton } from '@/components/delegates/delegate-view-button';
import { formatRank } from '@/lib/utils';
import type { AdminDelegate } from '@/types';

type AdminDelegateTableRowProperties = {
    delegate: AdminDelegate;
    onView?: (delegate: AdminDelegate) => void;
};

export function AdminDelegateTableRow({
    delegate,
    onView,
}: AdminDelegateTableRowProperties) {
    return (
        <tr className="group relative isolate">
            <td className="py-3 pl-6 text-gray-700 dark:text-dark-300">
                <span
                    aria-hidden="true"
                    className="absolute inset-x-1.5 inset-y-1 -z-10 rounded bg-gray-100 opacity-0 transition-default group-hover:opacity-100 dark:bg-dark-950"
                />
                <DelegateRowSeparator className="absolute inset-x-6 bottom-0 group-last:hidden" />
                {formatRank(delegate.rank)}
            </td>
            <td className="truncate py-3 pr-4 text-gray-900 dark:text-dark-50">
                <DelegateName delegate={delegate} />
            </td>
            <td className="py-3">
                <span className="flex">
                    <DelegateStatusBadge status={delegate.status} />
                </span>
            </td>
            <td className="py-3">
                <span className="flex md-lg:hidden">
                    <DelegateIconBadge
                        isPositive={delegate.is_claimed}
                        label={delegate.is_claimed ? 'Claimed' : 'Not Claimed'}
                    />
                </span>
                <span className="flex max-md-lg:hidden">
                    <DelegateClaimBadge isClaimed={delegate.is_claimed} />
                </span>
            </td>
            <td className="py-3">
                <span className="flex md-lg:hidden">
                    <DelegateIconBadge
                        isPositive={delegate.is_confirmed}
                        label={delegate.is_confirmed ? 'Confirmed' : 'Pending'}
                    />
                </span>
                <span className="flex max-md-lg:hidden">
                    <DelegateConfirmationBadge
                        isConfirmed={delegate.is_confirmed}
                    />
                </span>
            </td>
            <td className="py-3">
                <span className="flex">
                    <DelegateNotificationBadge
                        isNotified={delegate.is_notified}
                    />
                </span>
            </td>
            <td className="py-3 pr-6 text-right">
                <DelegateViewButton
                    name={delegateName(delegate)}
                    onClick={onView && (() => onView(delegate))}
                />
            </td>
        </tr>
    );
}
