import { router } from '@inertiajs/react';
import { AdminDelegateDetails } from '@/components/admin/admin-delegate-details';
import { AdminDelegateFilters } from '@/components/admin/admin-delegate-filters';
import { AdminDelegateTableCard } from '@/components/admin/admin-delegate-table-card';
import { AdminDelegateTableHead } from '@/components/admin/admin-delegate-table-head';
import { AdminDelegateTableRow } from '@/components/admin/admin-delegate-table-row';
import { AdminListEmptyState } from '@/components/admin/admin-list-empty-state';
import { DelegateRankHeader } from '@/components/delegates/delegate-rank-header';
import { DelegateTable } from '@/components/delegates/delegate-table';
import { DelegatesFilterPanel } from '@/components/delegates/delegates-filter-panel';
import { Pagination } from '@/components/pagination';
import { Checkbox } from '@/components/ui/checkbox';
import { useAdminDelegateDetails } from '@/hooks/use-admin-delegate-details';
import { useListSearch } from '@/hooks/use-list-search';
import { useNetworkTerms } from '@/hooks/use-network-terms';
import {
    capitalise,
    DEFAULT_SORT_DIRECTION,
    formatNumber,
    withoutDefaults,
} from '@/lib/utils';
import type {
    AdminDelegate,
    DelegateFilter,
    DelegateStatus,
    DelegateStatusCounts,
    ListQuery,
    PaginatedResource,
    SortDirection,
} from '@/types';
import { delegates as adminDelegates } from '@/routes/admin';

type AdminDelegatesTableProperties = {
    delegates: PaginatedResource<AdminDelegate>;
    statusCounts: DelegateStatusCounts;
    perPageOptions: number[];
    defaultPerPage: number;
    direction: SortDirection;
    search: string;
    status: DelegateStatus | null;
    filters: DelegateFilter[];
    toNotify: boolean;
    targetVersion: string | null;
};

export function AdminDelegatesTable({
    delegates,
    statusCounts,
    perPageOptions,
    defaultPerPage,
    direction,
    search,
    status,
    filters,
    toNotify,
    targetVersion,
}: AdminDelegatesTableProperties) {
    const terms = useNetworkTerms();
    const query = withoutDefaults(
        {
            per_page: delegates.meta.per_page,
            direction,
            search: search || undefined,
            status: status ?? undefined,
            filters: filters.length > 0 ? filters : undefined,
            to_notify: toNotify || undefined,
        },
        { per_page: defaultPerPage, direction: DEFAULT_SORT_DIRECTION },
    );

    const searchState = useListSearch({
        route: adminDelegates,
        query,
        search,
    });
    const details = useAdminDelegateDetails(delegates.data);

    const total = delegates.meta.total;
    const isEmpty = delegates.data.length === 0;
    const delegatesLabel = total === 1 ? terms.singular : terms.plural;
    const hasFilters = status !== null || filters.length > 0 || toNotify;
    const clearFiltersHref = adminDelegates.url({
        query: {
            ...query,
            status: undefined,
            filters: undefined,
            to_notify: undefined,
        },
    });

    const visit = (nextQuery: ListQuery) => {
        router.get(
            adminDelegates.url({ query: nextQuery }),
            {},
            { preserveState: true, preserveScroll: true },
        );
    };

    const handleFiltersChange = (nextFilters: DelegateFilter[]) => {
        visit({
            ...query,
            filters: nextFilters.length > 0 ? nextFilters : undefined,
        });
    };

    const handleToNotifyChange = (isChecked: boolean) => {
        visit({ ...query, to_notify: isChecked || undefined });
    };

    const emptyState = (
        <AdminListEmptyState
            noun={terms.plural}
            search={search}
            hasFilters={hasFilters}
            clearFiltersHref={clearFiltersHref}
            onClearSearch={searchState.handleClear}
        />
    );

    return (
        <div className="flex flex-col gap-4 md:gap-3">
            <DelegatesFilterPanel
                searchId="admin-delegates-search"
                searchState={searchState}
                status={status}
                statusCounts={statusCounts}
                route={adminDelegates}
                query={query}
            />

            <section
                id="admin-delegates-list"
                aria-labelledby="admin-delegates-heading"
                className="flex flex-col gap-3 md:gap-0 md:rounded-xl md:border md:border-gray-300 md:bg-white dark:md:border-dark-700 dark:md:bg-dark-900"
            >
                <h2 id="admin-delegates-heading" className="sr-only">
                    {search === '' && !hasFilters
                        ? `All ${formatNumber(total)} ${delegatesLabel}`
                        : `${formatNumber(total)} ${delegatesLabel} found`}
                </h2>

                <div className="flex flex-col gap-3 md:flex-row md:items-center md:justify-between md:px-6 md:py-3">
                    <label
                        htmlFor="admin-delegates-to-notify"
                        className="flex cursor-pointer items-center gap-2 text-sm leading-5 font-semibold text-gray-700 max-md:self-start dark:text-dark-200"
                    >
                        <Checkbox
                            id="admin-delegates-to-notify"
                            checked={toNotify}
                            onCheckedChange={(state) =>
                                handleToNotifyChange(state === true)
                            }
                            className="border-2 border-gray-300"
                        />
                        Show users to notify
                    </label>
                    <AdminDelegateFilters
                        selected={filters}
                        onChange={handleFiltersChange}
                    />
                </div>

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
                                onView={details.handleView}
                            />
                        ))}
                    </tbody>
                </DelegateTable>

                {isEmpty && (
                    <div className="rounded-lg border border-gray-300 bg-white px-4 py-6 md:hidden dark:border-dark-700 dark:bg-dark-900">
                        {emptyState}
                    </div>
                )}

                <ul className="flex flex-col gap-3 md:hidden">
                    {delegates.data.map((delegate) => (
                        <AdminDelegateTableCard
                            key={delegate.address}
                            delegate={delegate}
                            onView={details.handleView}
                        />
                    ))}
                </ul>

                <div className="border-t border-gray-300 pt-3 md:px-6 md:pb-4 dark:border-dark-700">
                    <Pagination
                        label={`${capitalise(terms.plural)} pagination`}
                        resource={delegates}
                        perPageOptions={perPageOptions}
                        defaultPerPage={defaultPerPage}
                        route={adminDelegates}
                        query={query}
                        scrollTargetId="admin-delegates-list"
                    />
                </div>
            </section>

            <AdminDelegateDetails
                delegate={details.selectedDelegate}
                targetVersion={targetVersion}
                open={details.isOpen}
                onOpenChange={details.setIsOpen}
            />
        </div>
    );
}
