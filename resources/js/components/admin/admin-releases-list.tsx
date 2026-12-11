import { router } from '@inertiajs/react';
import NoReleasesFoundDarkIllustration from '@/../images/no-releases-found-dark.svg?react';
import NoReleasesFoundIllustration from '@/../images/no-releases-found.svg?react';
import NoReleasesYetDarkIllustration from '@/../images/no-releases-yet-dark.svg?react';
import NoReleasesYetIllustration from '@/../images/no-releases-yet.svg?react';
import { AdminListEmptyState } from '@/components/admin/admin-list-empty-state';
import { AdminReleaseCard } from '@/components/admin/admin-release-card';
import { Pagination } from '@/components/pagination';
import { QuickFilters } from '@/components/quick-filters';
import { SearchInput } from '@/components/search-input';
import { StatusTabs } from '@/components/status-tabs';
import { useListSearch } from '@/hooks/use-list-search';
import { useNetworkTerms } from '@/hooks/use-network-terms';
import { releaseTypeLabels } from '@/lib/releases';
import type {
    AdminRelease,
    ListQuery,
    PaginatedResource,
    ReleaseFilter,
    ReleaseStatus,
    ReleaseStatusCounts,
} from '@/types';
import { releases as adminReleases } from '@/routes/admin';

type StatusTab = ReleaseStatus | 'all';

type AdminReleasesListProperties = {
    releases: PaginatedResource<AdminRelease>;
    statusCounts: ReleaseStatusCounts;
    perPageOptions: number[];
    search: string;
    status: ReleaseStatus | null;
    filters: ReleaseFilter[];
    onEditRelease: (release: AdminRelease) => void;
};

const tabs: StatusTab[] = ['all', 'published', 'draft'];

const tabLabels: Record<StatusTab, string> = {
    all: 'All',
    published: 'Published',
    draft: 'Draft',
};

const filterOptions: ReleaseFilter[] = [
    'network_upgrade',
    'regular',
    'all_confirmed',
];

const filterLabels: Record<ReleaseFilter, string> = {
    network_upgrade: releaseTypeLabels.network_upgrade,
    regular: releaseTypeLabels.regular,
    all_confirmed: 'All confirmed',
};

export function AdminReleasesList({
    releases,
    statusCounts,
    perPageOptions,
    search,
    status,
    filters,
    onEditRelease,
}: AdminReleasesListProperties) {
    const terms = useNetworkTerms();
    const query: ListQuery = {
        per_page: releases.meta.per_page,
        search: search || undefined,
        status: status ?? undefined,
        filters: filters.length > 0 ? filters : undefined,
    };

    const searchState = useListSearch({
        route: adminReleases,
        query,
        search,
    });

    const hasFilters = status !== null || filters.length > 0;
    const hasNoReleases = statusCounts.all === 0;

    const handleFiltersChange = (nextFilters: ReleaseFilter[]) => {
        router.get(
            adminReleases.url({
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
        <div id="admin-releases-list" className="flex flex-col gap-3">
            <div className="overflow-hidden rounded-lg border border-gray-300 bg-white md:rounded-xl dark:border-dark-700 dark:bg-dark-900">
                <StatusTabs
                    label="Release status"
                    tabs={tabs}
                    labels={tabLabels}
                    counts={statusCounts}
                    activeTab={status ?? 'all'}
                    urlFor={(tab) =>
                        adminReleases.url({
                            query: {
                                ...query,
                                status: tab === 'all' ? undefined : tab,
                            },
                        })
                    }
                />
                <div className="flex flex-col gap-3 px-4 pt-3 pb-4 sm:flex-row sm:items-center sm:gap-8 md:flex-col md:items-stretch md:gap-3 md:px-6 md:pt-3 md:pb-3 lg:flex-row lg:items-center lg:justify-between">
                    <QuickFilters
                        options={filterOptions}
                        labels={filterLabels}
                        selected={filters}
                        onChange={handleFiltersChange}
                        isDisabled={hasNoReleases && filters.length === 0}
                    />
                    <form
                        role="search"
                        onSubmit={searchState.handleSubmit}
                        className="min-w-0 flex-1 lg:w-70 lg:flex-none xl:max-w-120 xl:flex-1"
                    >
                        <SearchInput
                            id="admin-releases-search"
                            label="Search releases by version or title"
                            searchState={searchState}
                            placeholder="Search releases"
                            className="h-9 border-gray-400 dark:border-dark-500"
                            inputClassName="text-base leading-5"
                        />
                    </form>
                </div>
            </div>

            {releases.data.length === 0 ? (
                <div className="flex items-center justify-center rounded-lg border border-gray-300 bg-white px-4 py-6 md:min-h-79 md:rounded-xl dark:border-dark-700 dark:bg-dark-900">
                    <AdminListEmptyState
                        noun="releases"
                        search={search}
                        hasFilters={hasFilters}
                        filteredTitle="No matching releases"
                        searchIllustration={NoReleasesFoundIllustration}
                        searchDarkIllustration={NoReleasesFoundDarkIllustration}
                        blankSlate={
                            hasNoReleases
                                ? {
                                      title: 'No releases yet',
                                      description: `Create your first release to notify ${terms.plural} about a ${terms.software} update.`,
                                      illustration: NoReleasesYetIllustration,
                                      darkIllustration:
                                          NoReleasesYetDarkIllustration,
                                  }
                                : undefined
                        }
                        onClearSearch={searchState.handleClear}
                    />
                </div>
            ) : (
                <ul aria-label="Releases" className="flex flex-col gap-3">
                    {releases.data.map((release) => (
                        <AdminReleaseCard
                            key={release.id}
                            release={release}
                            onEdit={() => onEditRelease(release)}
                        />
                    ))}
                </ul>
            )}

            {releases.meta.last_page > 1 && (
                <Pagination
                    label="Releases pagination"
                    resource={releases}
                    perPageOptions={perPageOptions}
                    route={adminReleases}
                    query={query}
                    scrollTargetId="admin-releases-list"
                />
            )}
        </div>
    );
}
