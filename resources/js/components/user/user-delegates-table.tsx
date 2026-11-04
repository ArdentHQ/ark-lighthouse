import { router } from '@inertiajs/react';
import { useState } from 'react';
import { AdminListEmptyState } from '@/components/admin/admin-list-empty-state';
import { DelegateClaimAction } from '@/components/delegates/delegate-claim-action';
import { DelegateClaimPanel } from '@/components/delegates/delegate-claim-panel';
import { DelegateClaimTableCard } from '@/components/delegates/delegate-claim-table-card';
import { DelegateClaimTableHead } from '@/components/delegates/delegate-claim-table-head';
import { DelegateClaimTableRow } from '@/components/delegates/delegate-claim-table-row';
import { DelegateRankHeader } from '@/components/delegates/delegate-rank-header';
import { DelegateTable } from '@/components/delegates/delegate-table';
import { DelegateUnclaimPanel } from '@/components/delegates/delegate-unclaim-panel';
import { DelegatesFilterPanel } from '@/components/delegates/delegates-filter-panel';
import { Pagination } from '@/components/pagination';
import { useListSearch } from '@/hooks/use-list-search';
import { formatNumber } from '@/lib/utils';
import type {
    DelegateClaim,
    DelegateFilter,
    DelegateStatus,
    DelegateStatusCounts,
    ListQuery,
    PaginatedResource,
    SortDirection,
    UserDelegate,
} from '@/types';
import { index as delegatesIndex } from '@/routes/delegates';

type UserDelegatesTableProperties = {
    delegates: PaginatedResource<UserDelegate>;
    statusCounts: DelegateStatusCounts;
    perPageOptions: number[];
    direction: SortDirection;
    search: string;
    status: DelegateStatus | null;
    filters: DelegateFilter[];
    claim: DelegateClaim | null;
};

const filterOptions: DelegateFilter[] = ['standby', 'unclaimed'];

const filterLabels: Record<DelegateFilter, string> = {
    standby: 'Not forging',
    not_confirmed: 'Not confirmed',
    unclaimed: 'Unclaimed',
};

export function UserDelegatesTable({
    delegates,
    statusCounts,
    perPageOptions,
    direction,
    search,
    status,
    filters,
    claim,
}: UserDelegatesTableProperties) {
    const query: ListQuery = {
        per_page: delegates.meta.per_page,
        direction,
        search: search || undefined,
        status: status ?? undefined,
        filters: filters.length > 0 ? filters : undefined,
    };

    const [unclaimingDelegate, setUnclaimingDelegate] =
        useState<UserDelegate | null>(null);

    const searchState = useListSearch({
        route: delegatesIndex,
        query,
        search,
    });

    const total = delegates.meta.total;
    const isEmpty = delegates.data.length === 0;
    const delegatesLabel = total === 1 ? 'delegate' : 'delegates';
    const hasFilters = status !== null || filters.length > 0;
    const clearFiltersHref = delegatesIndex.url({
        query: { ...query, status: undefined, filters: undefined },
    });

    const handleClaim = (delegate: UserDelegate) => {
        router.get(
            delegatesIndex.url({ mergeQuery: { claim: delegate.username } }),
            {},
            {
                only: ['claim'],
                preserveState: true,
                preserveScroll: true,
                replace: true,
            },
        );
    };

    const handleCloseClaim = () => {
        router.replace({
            url: delegatesIndex.url({ mergeQuery: { claim: null } }),
            props: (currentProps) => ({ ...currentProps, claim: null }),
            preserveState: true,
            preserveScroll: true,
        });
    };

    const emptyState = (
        <AdminListEmptyState
            noun="delegates"
            search={search}
            hasFilters={hasFilters}
            clearFiltersHref={clearFiltersHref}
            onClearSearch={searchState.handleClear}
        />
    );

    return (
        <div className="flex flex-col gap-4 md:gap-3">
            <DelegatesFilterPanel
                searchId="user-delegates-search"
                searchState={searchState}
                status={status}
                statusCounts={statusCounts}
                filterOptions={filterOptions}
                filterLabels={filterLabels}
                filters={filters}
                route={delegatesIndex}
                query={query}
            />

            <section
                aria-labelledby="user-delegates-heading"
                className="flex flex-col gap-3 md:gap-0 md:rounded-xl md:border md:border-gray-300 md:bg-white"
            >
                <h2
                    id="user-delegates-heading"
                    className="text-sm leading-5 font-medium text-gray-700 md:px-6 md:py-2"
                >
                    {search === '' && !hasFilters
                        ? `All ${formatNumber(total)} ${delegatesLabel}`
                        : `${formatNumber(total)} ${delegatesLabel} found`}
                </h2>

                <DelegateTable className="max-md:hidden">
                    <DelegateClaimTableHead
                        rankHeader={
                            <DelegateRankHeader
                                direction={direction}
                                route={delegatesIndex}
                                query={query}
                                className="w-25.5"
                            />
                        }
                    />
                    <tbody>
                        {isEmpty && (
                            <tr>
                                <td colSpan={6} className="px-6 py-6">
                                    {emptyState}
                                </td>
                            </tr>
                        )}
                        {delegates.data.map((delegate) => (
                            <DelegateClaimTableRow
                                key={delegate.address}
                                delegate={delegate}
                                action={
                                    <DelegateClaimAction
                                        delegate={delegate}
                                        isClaimedByUser={
                                            delegate.is_claimed_by_user
                                        }
                                        onClaim={() => handleClaim(delegate)}
                                        onUnclaim={() =>
                                            setUnclaimingDelegate(delegate)
                                        }
                                    />
                                }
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
                        <DelegateClaimTableCard
                            key={delegate.address}
                            delegate={delegate}
                            action={
                                <DelegateClaimAction
                                    delegate={delegate}
                                    isClaimedByUser={
                                        delegate.is_claimed_by_user
                                    }
                                    onClaim={() => handleClaim(delegate)}
                                    onUnclaim={() =>
                                        setUnclaimingDelegate(delegate)
                                    }
                                />
                            }
                        />
                    ))}
                </ul>

                <div className="border-t border-gray-300 pt-3 md:px-6 md:pb-4">
                    <Pagination
                        label="Delegates pagination"
                        resource={delegates}
                        perPageOptions={perPageOptions}
                        route={delegatesIndex}
                        query={query}
                    />
                </div>
            </section>

            <DelegateClaimPanel claim={claim} onClose={handleCloseClaim} />
            <DelegateUnclaimPanel
                delegate={unclaimingDelegate}
                onClose={() => setUnclaimingDelegate(null)}
            />
        </div>
    );
}
