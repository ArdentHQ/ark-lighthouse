import { Head } from '@inertiajs/react';
import { AdminDelegatesTable } from '@/components/admin/admin-delegates-table';
import { DelegateStats } from '@/components/admin/delegate-stats';
import { HighlightedText } from '@/components/highlighted-text';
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
            <Head title={capitalise(terms.plural)} />
            <div className="flex flex-col gap-6">
                <section className="flex flex-col gap-0.5">
                    <h1 className="text-2xl leading-9 font-semibold md:text-4xl md:leading-13">
                        <HighlightedText className="px-3 dark:px-0">
                            {capitalise(terms.plural)}
                        </HighlightedText>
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
