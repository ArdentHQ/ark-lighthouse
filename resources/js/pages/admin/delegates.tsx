import { AdminDelegatesTable } from '@/components/admin/admin-delegates-table';
import { DelegateStats } from '@/components/admin/delegate-stats';
import { PageHead } from '@/components/page-head';
import { useNetworkTerms } from '@/hooks/use-network-terms';
import { capitalise } from '@/lib/utils';
import type {
    AdminDelegate,
    DelegateFilter,
    DelegateStats as DelegateStatsData,
    DelegateStatus,
    DelegateStatusCounts,
    PaginatedResource,
    SortDirection,
} from '@/types';

type AdminDelegatesProperties = {
    stats: DelegateStatsData;
    statusCounts: DelegateStatusCounts;
    delegates: PaginatedResource<AdminDelegate>;
    perPageOptions: number[];
    defaultPerPage: number;
    direction: SortDirection;
    search: string;
    status: DelegateStatus | null;
    filters: DelegateFilter[];
    toNotify: boolean;
    targetVersion: string | null;
};

export default function AdminDelegates({
    stats,
    ...tableProperties
}: AdminDelegatesProperties) {
    const terms = useNetworkTerms();

    return (
        <>
            <PageHead
                title={`${capitalise(terms.plural)} - Admin`}
                description={`Review every ${terms.singular}, its claim status and the version it runs.`}
                noIndex
            />
            <div className="flex flex-col gap-6">
                <section className="flex flex-col gap-0.5">
                    <h1 className="text-2xl leading-9 font-semibold text-gray-900 md:text-4xl md:leading-13 dark:text-dark-50">
                        {capitalise(terms.plural)}
                    </h1>
                    <p className="text-sm leading-5 font-medium text-gray-700 dark:text-dark-200">
                        View and manage registered {terms.plural}, claims, and
                        update confirmations.
                    </p>
                </section>
                <DelegateStats stats={stats} />
                <AdminDelegatesTable {...tableProperties} />
            </div>
        </>
    );
}
