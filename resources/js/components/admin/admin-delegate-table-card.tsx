import { DelegateCard } from '@/components/delegates/delegate-card';
import { DelegateCardField } from '@/components/delegates/delegate-card-field';
import { DelegateClaimBadge } from '@/components/delegates/delegate-claim-badge';
import { DelegateConfirmationBadge } from '@/components/delegates/delegate-confirmation-badge';
import {
    DelegateName,
    delegateName,
} from '@/components/delegates/delegate-name';
import { DelegateNotificationBadge } from '@/components/delegates/delegate-notification-badge';
import { DelegateStatusBadge } from '@/components/delegates/delegate-status-badge';
import { DelegateViewButton } from '@/components/delegates/delegate-view-button';
import { formatRank } from '@/lib/utils';
import type { AdminDelegate } from '@/types';

type AdminDelegateTableCardProperties = {
    delegate: AdminDelegate;
    onView?: (delegate: AdminDelegate) => void;
};

type AdminDelegateTableCardFieldProperties = React.ComponentProps<
    typeof DelegateCardField
>;

export function AdminDelegateTableCard({
    delegate,
    onView,
}: AdminDelegateTableCardProperties) {
    return (
        <DelegateCard
            className="rounded-md bg-white sm:rounded dark:bg-dark-900"
            headerClassName="py-3"
            title={
                <span className="flex min-w-0 flex-1 items-center gap-3">
                    <span className="shrink-0 text-gray-700 dark:text-dark-300">
                        #{formatRank(delegate.rank)}
                    </span>
                    <span
                        aria-hidden="true"
                        className="h-4.25 w-px shrink-0 bg-gray-300 dark:bg-dark-700"
                    />
                    <span className="truncate text-gray-900 dark:text-dark-50">
                        <DelegateName delegate={delegate} />
                    </span>
                </span>
            }
            action={
                <DelegateViewButton
                    name={delegateName(delegate)}
                    onClick={onView && (() => onView(delegate))}
                />
            }
        >
            <dl className="flex flex-col gap-4 px-4 pt-3 pb-4 sm:grid sm:grid-cols-[1fr_11.375rem_6rem] sm:gap-0">
                <AdminDelegateTableCardField label="Status">
                    <DelegateStatusBadge status={delegate.status} />
                    <DelegateClaimBadge isClaimed={delegate.is_claimed} />
                </AdminDelegateTableCardField>
                <AdminDelegateTableCardField label="Confirmation">
                    <DelegateConfirmationBadge
                        isConfirmed={delegate.is_confirmed}
                    />
                </AdminDelegateTableCardField>
                <AdminDelegateTableCardField label="Notification">
                    <DelegateNotificationBadge
                        isNotified={delegate.is_notified}
                    />
                </AdminDelegateTableCardField>
            </dl>
        </DelegateCard>
    );
}

function AdminDelegateTableCardField(
    properties: AdminDelegateTableCardFieldProperties,
) {
    return (
        <DelegateCardField labelClassName="text-sm leading-5" {...properties} />
    );
}
