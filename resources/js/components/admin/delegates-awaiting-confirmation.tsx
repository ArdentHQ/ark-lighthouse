import { Link } from '@inertiajs/react';
import { AdminDelegateDetails } from '@/components/admin/admin-delegate-details';
import { AdminDelegateTableCard } from '@/components/admin/admin-delegate-table-card';
import { AdminDelegateTableHead } from '@/components/admin/admin-delegate-table-head';
import { AdminDelegateTableRow } from '@/components/admin/admin-delegate-table-row';
import { DelegateRowSeparator } from '@/components/delegates/delegate-row-separator';
import { DelegateTable } from '@/components/delegates/delegate-table';
import { useAdminDelegateDetails } from '@/hooks/use-admin-delegate-details';
import { formatNumber } from '@/lib/utils';
import type { AwaitingConfirmation } from '@/types';
import { delegates as adminDelegates } from '@/routes/admin';

type DelegatesAwaitingConfirmationProperties = {
    awaitingConfirmation: AwaitingConfirmation;
    targetVersion: string | null;
};

type DelegatesAwaitingConfirmationFooterProperties = {
    total: number;
    unclaimed: number;
};

export function DelegatesAwaitingConfirmation({
    awaitingConfirmation,
    targetVersion,
}: DelegatesAwaitingConfirmationProperties) {
    const { delegates, total, unclaimed } = awaitingConfirmation;
    const details = useAdminDelegateDetails(delegates);
    const isEmpty = delegates.length === 0;

    return (
        <section
            aria-labelledby="awaiting-confirmation-heading"
            className="flex flex-col gap-3 sm:rounded-md sm:border sm:border-gray-300 sm:bg-white sm:px-4 sm:pt-3 sm:pb-4 md:px-0"
        >
            <h2
                id="awaiting-confirmation-heading"
                className="text-base leading-6 font-semibold text-gray-900 md:px-6 md:text-lg md:leading-7.5"
            >
                Delegates awaiting confirmation
            </h2>

            <div className="flex flex-col gap-3 md:gap-0">
                <DelegateTable className="max-md:hidden">
                    <AdminDelegateTableHead />
                    <tbody>
                        {isEmpty && (
                            <tr>
                                <td
                                    colSpan={7}
                                    className="px-6 py-3 text-center text-gray-900"
                                >
                                    No delegates awaiting confirmation
                                </td>
                            </tr>
                        )}
                        {delegates.map((delegate) => (
                            <AdminDelegateTableRow
                                key={delegate.address}
                                delegate={delegate}
                                onView={details.handleView}
                            />
                        ))}
                    </tbody>
                </DelegateTable>

                {isEmpty && (
                    <p className="text-center text-sm leading-5 font-semibold text-gray-900 md:hidden">
                        No delegates awaiting confirmation
                    </p>
                )}

                <ul className="flex flex-col gap-3 md:hidden">
                    {delegates.map((delegate) => (
                        <AdminDelegateTableCard
                            key={delegate.address}
                            delegate={delegate}
                            onView={details.handleView}
                        />
                    ))}
                </ul>

                <DelegateRowSeparator className="sm:hidden" />

                <DelegatesAwaitingConfirmationFooter
                    total={total}
                    unclaimed={unclaimed}
                />
            </div>

            <AdminDelegateDetails
                delegate={details.selectedDelegate}
                targetVersion={targetVersion}
                open={details.isOpen}
                onOpenChange={details.setIsOpen}
            />
        </section>
    );
}

function DelegatesAwaitingConfirmationFooter({
    total,
    unclaimed,
}: DelegatesAwaitingConfirmationFooterProperties) {
    const notConfirmedLabel =
        total === 1
            ? 'active delegate has not confirmed'
            : 'active delegates have not confirmed';

    return (
        <div className="flex flex-wrap items-center justify-between gap-x-2 gap-y-1 text-sm leading-5 font-semibold text-gray-700 md:border-t md:border-gray-300 md:px-6 md:pt-3">
            <p className="flex flex-wrap items-center gap-x-2 max-sm:contents">
                <span className="max-sm:w-full">
                    {formatNumber(total)} {notConfirmedLabel}
                </span>
                <span
                    aria-hidden="true"
                    className="h-3 w-px bg-gray-300 max-sm:hidden"
                />
                <span>
                    {formatNumber(unclaimed)} {unclaimed === 1 ? 'is' : 'are'}{' '}
                    unclaimed
                </span>
            </p>
            {total > 0 && (
                <Link
                    href={adminDelegates()}
                    className="-mx-1 cursor-pointer rounded px-1 text-blue-600 outline-none transition-default hover:text-blue-700 focus-visible:ring-3 focus-visible:ring-blue-600/50"
                >
                    View all {formatNumber(total)}
                </Link>
            )}
        </div>
    );
}
