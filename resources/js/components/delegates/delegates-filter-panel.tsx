import { SearchInput } from '@/components/search-input';
import { StatusTabs } from '@/components/status-tabs';
import type { ListSearchState } from '@/hooks/use-list-search';
import type {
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
    route,
    query,
}: DelegatesFilterPanelProperties) {
    return (
        <div className="overflow-hidden rounded-lg border border-gray-300 bg-white md:rounded-xl">
            <StatusTabs
                label="Delegate status"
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
            <form
                role="search"
                onSubmit={searchState.handleSubmit}
                className="px-4 pt-3 pb-4 md:px-6 md:pb-3"
            >
                <SearchInput
                    id={searchId}
                    label="Search delegates by name, address, or public key"
                    searchState={searchState}
                    placeholder="Search by delegate name or address..."
                    compactPlaceholder="Search ..."
                    className="h-9 border-gray-400"
                    inputClassName="text-sm leading-5 sm:text-base"
                />
            </form>
        </div>
    );
}
