import { DelegateClaimAction } from '@/components/delegates/delegate-claim-action';
import { DelegateClaimTableCard } from '@/components/delegates/delegate-claim-table-card';
import { DelegateClaimTableHead } from '@/components/delegates/delegate-claim-table-head';
import { DelegateClaimTableRow } from '@/components/delegates/delegate-claim-table-row';
import { DelegateRankHeader } from '@/components/delegates/delegate-rank-header';
import { DelegateTable } from '@/components/delegates/delegate-table';
import { DelegatesSearch } from '@/components/home/delegates-search';
import { Pagination } from '@/components/pagination';
import { useNetworkTerms } from '@/hooks/use-network-terms';
import {
    capitalise,
    DEFAULT_SORT_DIRECTION,
    formatNumber,
    withoutDefaults,
} from '@/lib/utils';
import type { Delegate, PaginatedResource, SortDirection } from '@/types';
import { home } from '@/routes';

type DelegatesTableProperties = {
    delegates: PaginatedResource<Delegate>;
    perPageOptions: number[];
    defaultPerPage: number;
    direction: SortDirection;
    search: string;
};

type DelegatesEmptyStateProperties = {
    search: string;
};

export function DelegatesTable({
    delegates,
    perPageOptions,
    defaultPerPage,
    direction,
    search,
}: DelegatesTableProperties) {
    const terms = useNetworkTerms();
    const query = withoutDefaults(
        {
            per_page: delegates.meta.per_page,
            direction,
            search: search || undefined,
        },
        { per_page: defaultPerPage, direction: DEFAULT_SORT_DIRECTION },
    );
    const total = delegates.meta.total;
    const isEmpty = delegates.data.length === 0;
    const delegatesLabel = total === 1 ? terms.singular : terms.plural;

    return (
        <section
            id="delegates-list"
            aria-labelledby="delegates-heading"
            className="flex flex-col gap-3 border-gray-300 max-md:-mx-6 max-md:border-t max-md:px-6 max-md:pt-4 md:rounded-xl md:border md:bg-white md:p-2 dark:border-dark-700 dark:md:bg-dark-900"
        >
            <DelegatesSearch search={search} query={query} />

            <div className="flex flex-col gap-2 md:gap-0 md:rounded-lg md:border md:border-gray-300 dark:md:border-dark-700">
                <h2
                    id="delegates-heading"
                    className="text-sm leading-5 font-medium text-gray-700 md:px-6 md:py-2 dark:text-dark-200"
                >
                    {search === ''
                        ? `All ${formatNumber(total)} ${delegatesLabel}`
                        : `${formatNumber(total)} ${delegatesLabel} found`}
                </h2>

                <DelegateTable className="max-md:hidden">
                    <DelegateClaimTableHead
                        rankHeader={
                            <DelegateRankHeader
                                direction={direction}
                                route={home}
                                query={query}
                                className="w-25.5"
                            />
                        }
                    />
                    <tbody>
                        {isEmpty && (
                            <tr>
                                <td colSpan={6} className="px-6 py-3">
                                    <DelegatesEmptyState search={search} />
                                </td>
                            </tr>
                        )}
                        {delegates.data.map((delegate) => (
                            <DelegateClaimTableRow
                                key={delegate.address}
                                delegate={delegate}
                                action={
                                    <DelegateClaimAction delegate={delegate} />
                                }
                            />
                        ))}
                    </tbody>
                </DelegateTable>

                {isEmpty && (
                    <div className="py-3 md:hidden">
                        <DelegatesEmptyState search={search} />
                    </div>
                )}

                <ul className="flex flex-col gap-3 md:hidden">
                    {delegates.data.map((delegate) => (
                        <DelegateClaimTableCard
                            key={delegate.address}
                            delegate={delegate}
                            action={<DelegateClaimAction delegate={delegate} />}
                        />
                    ))}
                </ul>

                <div className="border-t border-gray-300 max-md:-mx-6 max-md:mt-2 max-md:px-6 max-md:pt-4 md:px-6 md:pt-3 md:pb-4 dark:border-dark-700">
                    <Pagination
                        label={`${capitalise(terms.plural)} pagination`}
                        resource={delegates}
                        perPageOptions={perPageOptions}
                        defaultPerPage={defaultPerPage}
                        route={home}
                        query={query}
                        scrollTargetId="delegates-list"
                    />
                </div>
            </div>
        </section>
    );
}

function DelegatesEmptyState({ search }: DelegatesEmptyStateProperties) {
    const terms = useNetworkTerms();

    return (
        <div className="flex flex-col items-center gap-0.5 text-center text-sm leading-5">
            <p className="font-semibold text-gray-900 dark:text-dark-50">
                No {terms.plural} found
            </p>
            {search !== '' && (
                <p className="font-normal break-words text-gray-700 dark:text-dark-200">
                    No {terms.plural} match "{search}". Try another name or
                    address.
                </p>
            )}
        </div>
    );
}
