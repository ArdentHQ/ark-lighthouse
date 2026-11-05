import { AdminDelegateDetails } from '@/components/admin/admin-delegate-details';
import { AdminDelegateTableCard } from '@/components/admin/admin-delegate-table-card';
import { AdminDelegateTableHead } from '@/components/admin/admin-delegate-table-head';
import { AdminDelegateTableRow } from '@/components/admin/admin-delegate-table-row';
import { AdminListEmptyState } from '@/components/admin/admin-list-empty-state';
import { DelegateRankHeader } from '@/components/delegates/delegate-rank-header';
import { DelegateTable } from '@/components/delegates/delegate-table';
import { DelegatesFilterPanel } from '@/components/delegates/delegates-filter-panel';
import { Pagination } from '@/components/pagination';
import { useAdminDelegateDetails } from '@/hooks/use-admin-delegate-details';
import { useListSearch } from '@/hooks/use-list-search';
import { formatNumber } from '@/lib/utils';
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
    direction: SortDirection;
    search: string;
    status: DelegateStatus | null;
    filters: DelegateFilter[];
    targetVersion: string | null;
};

const filterOptions: DelegateFilter[] = [
    'standby',
    'not_confirmed',
    'unclaimed',
];

const filterLabels: Record<DelegateFilter, string> = {
    standby: 'Standby',
    not_confirmed: 'Not confirmed',
    unclaimed: 'Unclaimed',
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
    const query: ListQuery = {
        per_page: delegates.meta.per_page,
        direction,
        search: search || undefined,
        status: status ?? undefined,
        filters: filters.length > 0 ? filters : undefined,
    };

    const searchState = useListSearch({
        route: adminDelegates,
        query,
        search,
    });
    const details = useAdminDelegateDetails(delegates.data);

    const total = delegates.meta.total;
    const isEmpty = delegates.data.length === 0;
    const delegatesLabel = total === 1 ? 'validator' : 'validators';
    const hasFilters = status !== null || filters.length > 0;
    const clearFiltersHref = adminDelegates.url({
        query: { ...query, status: undefined, filters: undefined },
    });

    const emptyState = (
        <AdminListEmptyState
            noun="validators"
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
                quickFilters={{
                    options: filterOptions,
                    labels: filterLabels,
                    selected: filters,
                }}
                route={adminDelegates}
                query={query}
            />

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
                                onView={details.handleView}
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
                            onView={details.handleView}
                        />
                    ))}
                </ul>

                <div className="border-t border-gray-300 pt-3 md:px-6 md:pb-4">
                    <Pagination
                        label="Validators pagination"
                        resource={delegates}
                        perPageOptions={perPageOptions}
                        route={adminDelegates}
                        query={query}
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
