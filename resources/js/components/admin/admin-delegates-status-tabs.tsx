import { StatusTabs } from '@/components/status-tabs';
import type { DelegateStatus, DelegateStatusCounts, ListQuery } from '@/types';
import { delegates as adminDelegates } from '@/routes/admin';

type StatusTab = DelegateStatus | 'all';

type AdminDelegatesStatusTabsProperties = {
    status: DelegateStatus | null;
    statusCounts: DelegateStatusCounts;
    query: ListQuery;
};

const tabs: StatusTab[] = ['all', 'active', 'standby', 'resigned'];

const labels: Record<StatusTab, string> = {
    all: 'All',
    active: 'Active',
    standby: 'Standby',
    resigned: 'Resigned',
};

export function AdminDelegatesStatusTabs({
    status,
    statusCounts,
    query,
}: AdminDelegatesStatusTabsProperties) {
    return (
        <StatusTabs
            label="Delegate status"
            tabs={tabs}
            labels={labels}
            counts={statusCounts}
            activeTab={status ?? 'all'}
            urlFor={(tab) =>
                adminDelegates.url({
                    query: {
                        ...query,
                        status: tab === 'all' ? undefined : tab,
                    },
                })
            }
        />
    );
}
