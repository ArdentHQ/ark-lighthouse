import { router } from '@inertiajs/react';
import { QuickFilters } from '@/components/quick-filters';
import type { DelegateFilter, ListQuery } from '@/types';
import { delegates as adminDelegates } from '@/routes/admin';

type AdminDelegatesQuickFiltersProperties = {
    filters: DelegateFilter[];
    query: ListQuery;
};

const options: DelegateFilter[] = ['standby', 'not_confirmed', 'unclaimed'];

const labels: Record<DelegateFilter, string> = {
    standby: 'Standby',
    not_confirmed: 'Not confirmed',
    unclaimed: 'Unclaimed',
};

export function AdminDelegatesQuickFilters({
    filters,
    query,
}: AdminDelegatesQuickFiltersProperties) {
    const handleChange = (nextFilters: DelegateFilter[]) => {
        router.get(
            adminDelegates.url({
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
        <QuickFilters
            options={options}
            labels={labels}
            selected={filters}
            onChange={handleChange}
        />
    );
}
