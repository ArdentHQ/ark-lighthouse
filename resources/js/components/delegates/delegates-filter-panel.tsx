import type { DelegatesQuickFilterOption } from '@/components/delegates/delegates-quick-filters';
import { DelegatesQuickFilters } from '@/components/delegates/delegates-quick-filters';
import { DelegatesSearchInput } from '@/components/delegates/delegates-search-input';
import { DelegatesStatusTabs } from '@/components/delegates/delegates-status-tabs';
import type { DelegatesSearchState } from '@/hooks/use-delegates-search';
import type {
    DelegateFilter,
    DelegateStatus,
    DelegateStatusCounts,
    DelegatesQuery,
    DelegatesRoute,
} from '@/types';

type DelegatesFilterPanelProperties = {
    searchId: string;
    searchState: DelegatesSearchState;
    status: DelegateStatus | null;
    statusCounts: DelegateStatusCounts;
    filterOptions: DelegatesQuickFilterOption[];
    filters: DelegateFilter[];
    route: DelegatesRoute;
    query: DelegatesQuery;
};

export function DelegatesFilterPanel({
    searchId,
    searchState,
    status,
    statusCounts,
    filterOptions,
    filters,
    route,
    query,
}: DelegatesFilterPanelProperties) {
    return (
        <div className="overflow-hidden rounded-lg border border-gray-300 bg-white md:rounded-xl">
            <DelegatesStatusTabs
                status={status}
                statusCounts={statusCounts}
                route={route}
                query={query}
            />
            <div className="flex flex-col gap-3 px-4 pt-3 pb-4 sm:flex-row sm:items-center sm:gap-8 md:flex-col md:items-stretch md:gap-3 md:px-6 md:pt-3 md:pb-3 xl:flex-row xl:items-center xl:justify-between">
                <DelegatesQuickFilters
                    options={filterOptions}
                    filters={filters}
                    route={route}
                    query={query}
                />
                <form
                    role="search"
                    onSubmit={searchState.handleSubmit}
                    className="min-w-0 flex-1 xl:max-w-120"
                >
                    <DelegatesSearchInput
                        id={searchId}
                        searchState={searchState}
                        placeholder="Search by delegate name or address..."
                        className="h-9 border-gray-400"
                        inputClassName="text-base leading-5"
                    />
                </form>
            </div>
        </div>
    );
}
