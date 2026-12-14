import { DelegateClaimBadge } from '@/components/delegates/delegate-claim-badge';
import { DelegateName } from '@/components/delegates/delegate-name';
import { DelegateRowSeparator } from '@/components/delegates/delegate-row-separator';
import { DelegateStatusBadge } from '@/components/delegates/delegate-status-badge';
import { DelegateAddress } from '@/components/home/delegate-address';
import { formatRank } from '@/lib/utils';
import type { Delegate } from '@/types';

type DelegateClaimTableRowProperties = {
    delegate: Delegate;
    action: React.ReactNode;
};

export function DelegateClaimTableRow({
    delegate,
    action,
}: DelegateClaimTableRowProperties) {
    return (
        <tr className="group relative isolate">
            <td className="py-3 pl-6 align-top text-gray-700 dark:text-dark-200">
                <span
                    aria-hidden="true"
                    className="absolute inset-x-1.5 inset-y-1 -z-10 rounded bg-gray-200 opacity-0 transition-default group-hover:opacity-100 dark:bg-dark-950"
                />
                <DelegateRowSeparator className="absolute inset-x-6 bottom-0 group-last:hidden" />
                {formatRank(delegate.rank)}
            </td>
            <td className="py-3 pr-4 align-top text-gray-900 dark:text-dark-50">
                <DelegateName
                    delegate={delegate}
                    fallback="N/A"
                    className="block truncate"
                />
                <DelegateAddress
                    delegate={delegate}
                    className="text-xs leading-4 text-gray-700 lg:hidden dark:text-dark-200"
                />
            </td>
            <td className="py-3 align-top">
                <DelegateStatusBadge status={delegate.status} />
            </td>
            <td className="py-3 align-top text-gray-700 max-lg:hidden dark:text-dark-200">
                <DelegateAddress
                    delegate={delegate}
                    className="w-50 justify-between"
                />
            </td>
            <td className="py-3 align-top">
                <DelegateClaimBadge isClaimed={delegate.is_claimed} />
            </td>
            <td className="py-3 pr-6 text-right align-top lg:align-middle">
                {action}
            </td>
        </tr>
    );
}
