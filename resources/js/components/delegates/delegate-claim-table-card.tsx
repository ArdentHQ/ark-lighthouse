import { DelegateCard } from '@/components/delegates/delegate-card';
import { DelegateCardField } from '@/components/delegates/delegate-card-field';
import { DelegateClaimBadge } from '@/components/delegates/delegate-claim-badge';
import { DelegateName } from '@/components/delegates/delegate-name';
import { DelegateStatusBadge } from '@/components/delegates/delegate-status-badge';
import { DelegateAddress } from '@/components/home/delegate-address';
import { formatRank } from '@/lib/utils';
import type { Delegate } from '@/types';

type DelegateClaimTableCardProperties = {
    delegate: Delegate;
    action: React.ReactNode;
};

export function DelegateClaimTableCard({
    delegate,
    action,
}: DelegateClaimTableCardProperties) {
    return (
        <DelegateCard
            title={
                <span className="truncate text-gray-900 dark:text-dark-50">
                    {delegate.rank !== null && (
                        <>
                            <span className="text-gray-700 dark:text-dark-200">
                                {formatRank(delegate.rank)}.
                            </span>{' '}
                        </>
                    )}
                    <DelegateName delegate={delegate} fallback="N/A" />
                </span>
            }
            action={action}
        >
            <dl className="flex flex-col gap-2 px-4 pt-2 pb-4 sm:flex-row sm:items-start sm:justify-between">
                <DelegateCardField label="Address">
                    <DelegateAddress
                        delegate={delegate}
                        className="justify-between text-sm leading-5 font-semibold text-gray-700 sm:w-45 dark:text-dark-200"
                    />
                </DelegateCardField>
                <div className="flex flex-col gap-2 sm:flex-row sm:gap-3">
                    <DelegateCardField label="Status">
                        <DelegateStatusBadge status={delegate.status} />
                    </DelegateCardField>
                    <DelegateCardField label="Claim">
                        <DelegateClaimBadge isClaimed={delegate.is_claimed} />
                    </DelegateCardField>
                </div>
            </dl>
        </DelegateCard>
    );
}
