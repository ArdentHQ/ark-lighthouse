import { router } from '@inertiajs/react';
import { QuickFilters } from '@/components/quick-filters';
import { SearchInput } from '@/components/search-input';
import { StatusTabs } from '@/components/status-tabs';
import type { ListSearchState } from '@/hooks/use-list-search';
import { cn } from '@/lib/utils';
import type {
    DelegateFilter,
    DelegateStatus,
    DelegateStatusCounts,
    ListQuery,
    ListRoute,
} from '@/types';

type StatusTab = DelegateStatus | 'all';

type DelegatesFilterPanelProperties = {
    searchId: string;
    searchState: ListSearchState;
    status: DelegateStatus | null;
    statusCounts: DelegateStatusCounts;
    quickFilters?: {
        options: DelegateFilter[];
        labels: Record<DelegateFilter, string>;
        selected: DelegateFilter[];
    };
    route: ListRoute;
    query: ListQuery;
};

const statusTabs: StatusTab[] = ['all', 'active', 'standby', 'resigned'];

const statusLabels: Record<StatusTab, string> = {
    all: 'All',
    active: 'Active',
    standby: 'Standby',
    resigned: 'Resigned',
};

export function DelegatesFilterPanel({
    searchId,
    searchState,
    status,
    statusCounts,
    quickFilters,
    route,
    query,
}: DelegatesFilterPanelProperties) {
    const handleFiltersChange = (nextFilters: DelegateFilter[]) => {
        router.get(
            route.url({
                query: {
                    ...query,
                    filters: nextFilters.length > 0 ? nextFilters : undefined,
                },
            }),
            {},
            { preserveState: true, preserveScroll: true },
        );
    };

    return (
        <div className="overflow-hidden rounded-lg border border-gray-300 bg-white md:rounded-xl">
            <StatusTabs
                label="Validator status"
                tabs={statusTabs}
                labels={statusLabels}
                counts={statusCounts}
                activeTab={status ?? 'all'}
                urlFor={(tab) =>
                    route.url({
                        query: {
                            ...query,
                            status: tab === 'all' ? undefined : tab,
                        },
                    })
                }
            />
            <div className="flex flex-col gap-3 px-4 pt-3 pb-4 sm:flex-row sm:items-center sm:gap-8 md:flex-col md:items-stretch md:gap-3 md:px-6 md:pt-3 md:pb-3 xl:flex-row xl:items-center xl:justify-between">
                {quickFilters && (
                    <QuickFilters
                        options={quickFilters.options}
                        labels={quickFilters.labels}
                        selected={quickFilters.selected}
                        onChange={handleFiltersChange}
                    />
                )}
                <form
                    role="search"
                    onSubmit={searchState.handleSubmit}
                    className={cn(
                        'min-w-0 flex-1',
                        quickFilters && 'xl:max-w-120',
                    )}
                >
                    <SearchInput
                        id={searchId}
                        label="Search validators by name, address, or public key"
                        searchState={searchState}
                        placeholder="Search by validator name or address..."
                        compactPlaceholder="Search ..."
                        className="h-9 border-gray-400"
                        inputClassName="text-sm leading-5 sm:text-base"
                    />
                </form>
            </div>
        </div>
    );
}
