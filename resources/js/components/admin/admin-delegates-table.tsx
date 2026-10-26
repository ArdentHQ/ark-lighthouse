import { useState } from 'react';
import { AdminDelegateDetails } from '@/components/admin/admin-delegate-details';
import { AdminDelegateTableCard } from '@/components/admin/admin-delegate-table-card';
import { AdminDelegateTableHead } from '@/components/admin/admin-delegate-table-head';
import { AdminDelegateTableRow } from '@/components/admin/admin-delegate-table-row';
import { AdminDelegatesEmptyState } from '@/components/admin/admin-delegates-empty-state';
import { AdminDelegatesQuickFilters } from '@/components/admin/admin-delegates-quick-filters';
import { AdminDelegatesStatusTabs } from '@/components/admin/admin-delegates-status-tabs';
import { DelegateRankHeader } from '@/components/delegates/delegate-rank-header';
import { DelegateTable } from '@/components/delegates/delegate-table';
import { DelegatesPagination } from '@/components/delegates/delegates-pagination';
import { DelegatesSearchInput } from '@/components/delegates/delegates-search-input';
import { useDelegatesSearch } from '@/hooks/use-delegates-search';
import { formatNumber } from '@/lib/utils';
import type {
    AdminDelegate,
    DelegateFilter,
    DelegateStatus,
    DelegateStatusCounts,
    DelegatesQuery,
    PaginatedResource,
    SortDirection,
} from '@/types';
import { delegates as adminDelegates } from '@/routes/admin';

type AdminDelegatesTableProperties = {
    delegates: PaginatedResource<AdminDelegate>;
    statusCounts: DelegateStatusCounts;
    perPageOptions: number[];
    direction: SortDirection;
    search: string;
    status: DelegateStatus | null;
    filters: DelegateFilter[];
    targetVersion: string | null;
};

export function AdminDelegatesTable({
    delegates,
    statusCounts,
    perPageOptions,
    direction,
    search,
    status,
    filters,
    targetVersion,
}: AdminDelegatesTableProperties) {
    const [selectedAddress, setSelectedAddress] = useState<string | null>(null);
    const [isDetailsOpen, setIsDetailsOpen] = useState(false);

    const query: DelegatesQuery = {
        per_page: delegates.meta.per_page,
        direction,
        search: search || undefined,
        status: status ?? undefined,
        filters: filters.length > 0 ? filters : undefined,
    };

    const searchState = useDelegatesSearch({
        route: adminDelegates,
        query,
        search,
    });

    const total = delegates.meta.total;
    const isEmpty = delegates.data.length === 0;
    const delegatesLabel = total === 1 ? 'delegate' : 'delegates';
    const hasFilters = status !== null || filters.length > 0;
    const clearFiltersHref = adminDelegates.url({
        query: { ...query, status: undefined, filters: undefined },
    });

    const selectedDelegate =
        delegates.data.find(
            (delegate) => delegate.address === selectedAddress,
        ) ?? null;

    const handleView = (delegate: AdminDelegate) => {
        setSelectedAddress(delegate.address);
        setIsDetailsOpen(true);
    };

    const emptyState = (
        <AdminDelegatesEmptyState
            search={search}
            hasFilters={hasFilters}
            clearFiltersHref={clearFiltersHref}
            onClearSearch={searchState.handleClear}
        />
    );

    return (
        <div className="flex flex-col gap-4 md:gap-3">
            <div className="overflow-hidden rounded-lg border border-gray-300 bg-white md:rounded-xl">
                <AdminDelegatesStatusTabs
                    status={status}
                    statusCounts={statusCounts}
                    query={query}
                />
                <div className="flex flex-col gap-3 px-4 pt-3 pb-4 sm:flex-row sm:items-center sm:gap-8 md:flex-col md:items-stretch md:gap-3 md:px-6 md:pt-3 md:pb-3 xl:flex-row xl:items-center xl:justify-between">
                    <AdminDelegatesQuickFilters
                        filters={filters}
                        query={query}
                    />
                    <form
                        role="search"
                        onSubmit={searchState.handleSubmit}
                        className="min-w-0 flex-1 xl:max-w-120"
                    >
                        <DelegatesSearchInput
                            id="admin-delegates-search"
                            searchState={searchState}
                            placeholder="Search by delegate name or address..."
                            className="h-9 border-gray-400"
                            inputClassName="text-base leading-5"
                        />
                    </form>
                </div>
            </div>

            <section
                aria-labelledby="admin-delegates-heading"
                className="flex flex-col gap-3 md:gap-0 md:rounded-xl md:border md:border-gray-300 md:bg-white"
            >
                <h2
                    id="admin-delegates-heading"
                    className="text-sm leading-5 font-medium text-gray-700 md:px-6 md:py-2"
                >
                    {search === '' && !hasFilters
                        ? `All ${formatNumber(total)} ${delegatesLabel}`
                        : `${formatNumber(total)} ${delegatesLabel} found`}
                </h2>

                <DelegateTable className="max-md:hidden">
                    <AdminDelegateTableHead
                        rankHeader={
                            <DelegateRankHeader
                                direction={direction}
                                route={adminDelegates}
                                query={query}
                                className="w-25.5"
                            />
                        }
                    />
                    <tbody>
                        {isEmpty && (
                            <tr>
                                <td colSpan={7} className="px-6 py-6">
                                    {emptyState}
                                </td>
                            </tr>
                        )}
                        {delegates.data.map((delegate) => (
                            <AdminDelegateTableRow
                                key={delegate.address}
                                delegate={delegate}
                                onView={handleView}
                            />
                        ))}
                    </tbody>
                </DelegateTable>

                {isEmpty && (
                    <div className="rounded-lg border border-gray-300 bg-white px-4 py-6 md:hidden">
                        {emptyState}
                    </div>
                )}

                <ul className="flex flex-col gap-3 md:hidden">
                    {delegates.data.map((delegate) => (
                        <AdminDelegateTableCard
                            key={delegate.address}
                            delegate={delegate}
                            onView={handleView}
                        />
                    ))}
                </ul>

                <div className="border-t border-gray-300 pt-3 md:px-6 md:pb-4">
                    <DelegatesPagination
                        delegates={delegates}
                        perPageOptions={perPageOptions}
                        route={adminDelegates}
                        query={query}
                    />
                </div>
            </section>

            <AdminDelegateDetails
                delegate={selectedDelegate}
                targetVersion={targetVersion}
                open={isDetailsOpen && selectedDelegate !== null}
                onOpenChange={setIsDetailsOpen}
            />
        </div>
    );
}
