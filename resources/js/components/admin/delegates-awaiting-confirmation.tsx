import { Link } from '@inertiajs/react';
import { AdminDelegateDetails } from '@/components/admin/admin-delegate-details';
import { AdminDelegateTableCard } from '@/components/admin/admin-delegate-table-card';
import { AdminDelegateTableHead } from '@/components/admin/admin-delegate-table-head';
import { AdminDelegateTableRow } from '@/components/admin/admin-delegate-table-row';
import { DelegateCard } from '@/components/delegates/delegate-card';
import { DelegateCardField } from '@/components/delegates/delegate-card-field';
import { DelegateRowSeparator } from '@/components/delegates/delegate-row-separator';
import { DelegateTable } from '@/components/delegates/delegate-table';
import { ValueSkeleton } from '@/components/value-skeleton';
import { useAdminDelegateDetails } from '@/hooks/use-admin-delegate-details';
import { useNetworkTerms } from '@/hooks/use-network-terms';
import { capitalise, formatNumber } from '@/lib/utils';
import type { AwaitingConfirmation } from '@/types';
import { delegates as adminDelegates } from '@/routes/admin';

type DelegatesAwaitingConfirmationProperties = {
    awaitingConfirmation?: AwaitingConfirmation;
    targetVersion: string | null;
};

type DelegatesAwaitingConfirmationFooterProperties = {
    total: number;
    unclaimed: number;
};

const LOADING_ROWS = [1, 2, 3, 4];

export function DelegatesAwaitingConfirmation({
    awaitingConfirmation,
    targetVersion,
}: DelegatesAwaitingConfirmationProperties) {
    const terms = useNetworkTerms();
    const isLoading = awaitingConfirmation === undefined;
    const delegates = awaitingConfirmation?.delegates ?? [];
    const details = useAdminDelegateDetails(delegates);
    const isEmpty = !isLoading && delegates.length === 0;

    return (
        <section
            aria-labelledby="awaiting-confirmation-heading"
            aria-busy={isLoading}
            className="flex flex-col gap-3 sm:rounded-md sm:border sm:border-gray-300 sm:bg-white sm:px-4 sm:pt-3 sm:pb-4 md:px-0 dark:sm:border-dark-700 dark:sm:bg-dark-900"
        >
            <h2
                id="awaiting-confirmation-heading"
                className="text-base leading-6 font-semibold text-gray-900 md:px-6 md:text-lg md:leading-7.5 dark:text-dark-50"
            >
                {capitalise(terms.plural)} awaiting confirmation
            </h2>

            <div className="flex flex-col gap-3 md:gap-0">
                <DelegateTable className="max-md:hidden">
                    <AdminDelegateTableHead />
                    <tbody>
                        {isLoading &&
                            LOADING_ROWS.map((row) => (
                                <DelegatesAwaitingConfirmationLoadingRow
                                    key={row}
                                />
                            ))}
                        {isEmpty && (
                            <tr>
                                <td
                                    colSpan={7}
                                    className="px-6 py-3 text-center text-gray-900 dark:text-dark-50"
                                >
                                    No {terms.plural} awaiting confirmation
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
                    <p className="text-center text-sm leading-5 font-semibold text-gray-900 md:hidden dark:text-dark-50">
                        No {terms.plural} awaiting confirmation
                    </p>
                )}

                <ul className="flex flex-col gap-3 md:hidden">
                    {isLoading &&
                        LOADING_ROWS.map((row) => (
                            <DelegatesAwaitingConfirmationLoadingCard
                                key={row}
                            />
                        ))}
                    {delegates.map((delegate) => (
                        <AdminDelegateTableCard
                            key={delegate.address}
                            delegate={delegate}
                            onView={details.handleView}
                        />
                    ))}
                </ul>

                <DelegateRowSeparator className="sm:hidden" />

                {isLoading ? (
                    <DelegatesAwaitingConfirmationLoadingFooter />
                ) : (
                    <DelegatesAwaitingConfirmationFooter
                        total={awaitingConfirmation.total}
                        unclaimed={awaitingConfirmation.unclaimed}
                    />
                )}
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
    const terms = useNetworkTerms();
    const notConfirmedLabel =
        total === 1
            ? `active ${terms.singular} has not confirmed`
            : `active ${terms.plural} have not confirmed`;

    return (
        <div className="flex flex-wrap items-center justify-between gap-x-2 gap-y-1 text-sm leading-5 font-semibold text-gray-700 md:border-t md:border-gray-300 md:px-6 md:pt-3 dark:text-dark-300 dark:md:border-dark-700">
            <p className="flex flex-wrap items-center gap-x-2 max-sm:contents">
                <span className="max-sm:w-full">
                    {formatNumber(total)} {notConfirmedLabel}
                </span>
                <span
                    aria-hidden="true"
                    className="h-3 w-px bg-gray-300 max-sm:hidden dark:bg-dark-700"
                />
                <span>
                    {formatNumber(unclaimed)} {unclaimed === 1 ? 'is' : 'are'}{' '}
                    unclaimed
                </span>
            </p>
            {total > 0 && (
                <Link
                    href={adminDelegates()}
                    className="-mx-1 cursor-pointer rounded px-1 text-blue-600 outline-none transition-default hover:text-blue-700 focus-visible:ring-3 focus-visible:ring-blue-600/50 dark:text-dark-blue-400 dark:hover:text-dark-blue-300"
                >
                    View all {formatNumber(total)}
                </Link>
            )}
        </div>
    );
}

function BadgeSkeleton() {
    return (
        <span className="flex h-5.5 w-14.5 overflow-hidden rounded border border-gray-300 dark:border-dark-700">
            <span className="flex w-4.5 items-center justify-center bg-gray-200 dark:bg-dark-800">
                <ValueSkeleton className="size-2 rounded-xs bg-gray-300 dark:bg-dark-700" />
            </span>
            <span className="flex flex-1 items-center justify-center">
                <ValueSkeleton className="h-3 w-5 bg-gray-300 dark:bg-dark-700" />
            </span>
        </span>
    );
}

function DelegatesAwaitingConfirmationLoadingRow() {
    return (
        <tr className="group relative">
            <td className="py-3 pl-6">
                <DelegateRowSeparator className="absolute inset-x-6 bottom-0 group-last:hidden" />
                <ValueSkeleton className="h-3.5 w-8" />
            </td>
            <td className="py-3 pr-4">
                <ValueSkeleton className="h-3.5 w-26 max-w-full" />
            </td>
            <td className="py-3">
                <BadgeSkeleton />
            </td>
            <td className="py-3">
                <BadgeSkeleton />
            </td>
            <td className="py-3">
                <BadgeSkeleton />
            </td>
            <td className="py-3">
                <BadgeSkeleton />
            </td>
            <td className="py-3 pr-6 text-right">
                <ValueSkeleton className="h-3.5 w-8" />
            </td>
        </tr>
    );
}

function DelegatesAwaitingConfirmationLoadingCard() {
    return (
        <DelegateCard
            className="rounded-md bg-white sm:rounded dark:bg-dark-900"
            headerClassName="py-3"
            title={
                <span className="flex h-5 min-w-0 flex-1 items-center gap-3">
                    <ValueSkeleton className="h-3.5 w-8 bg-gray-300 dark:bg-dark-700" />
                    <span
                        aria-hidden="true"
                        className="h-4.25 w-px shrink-0 bg-gray-300 dark:bg-dark-700"
                    />
                    <ValueSkeleton className="h-3.5 w-26 bg-gray-300 dark:bg-dark-700" />
                </span>
            }
            action={
                <ValueSkeleton className="h-3.5 w-8 bg-gray-300 dark:bg-dark-700" />
            }
        >
            <dl className="flex flex-col gap-4 px-4 pt-3 pb-4 sm:grid sm:grid-cols-[1fr_11.375rem_6rem] sm:gap-0">
                <DelegateCardField
                    label="Status"
                    labelClassName="text-sm leading-5"
                >
                    <BadgeSkeleton />
                    <BadgeSkeleton />
                </DelegateCardField>
                <DelegateCardField
                    label="Confirmation"
                    labelClassName="text-sm leading-5"
                >
                    <BadgeSkeleton />
                </DelegateCardField>
                <DelegateCardField
                    label="Notification"
                    labelClassName="text-sm leading-5"
                >
                    <BadgeSkeleton />
                </DelegateCardField>
            </dl>
        </DelegateCard>
    );
}

function DelegatesAwaitingConfirmationLoadingFooter() {
    return (
        <div className="flex flex-wrap items-center justify-between gap-x-2 gap-y-1 md:border-t md:border-gray-300 md:px-6 md:pt-3 dark:md:border-dark-700">
            <p className="flex h-5 flex-wrap items-center gap-x-2 max-sm:contents">
                <span className="flex h-5 items-center max-sm:w-full">
                    <ValueSkeleton className="h-3.5 w-26" />
                </span>
                <span
                    aria-hidden="true"
                    className="h-3 w-px bg-gray-300 max-sm:hidden"
                />
                <span className="flex h-5 items-center">
                    <ValueSkeleton className="h-3.5 w-26" />
                </span>
            </p>
            <span className="flex h-5 items-center">
                <ValueSkeleton className="h-3.5 w-26" />
            </span>
        </div>
    );
}
