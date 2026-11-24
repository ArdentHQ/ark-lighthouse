import { Link } from '@inertiajs/react';
import type { ComponentType, ReactNode, SVGProps } from 'react';
import NoDelegatesFoundDarkIllustration from '@/../images/no-delegates-found-dark.svg?react';
import NoDelegatesFoundIllustration from '@/../images/no-delegates-found.svg?react';
import NoMatchingFiltersDarkIllustration from '@/../images/no-published-release-dark.svg?react';
import NoMatchingFiltersIllustration from '@/../images/no-published-release.svg?react';
import { cn } from '@/lib/utils';

type Illustration = ComponentType<SVGProps<SVGSVGElement>>;

type AdminListEmptyStateProperties = {
    noun: string;
    search: string;
    hasFilters: boolean;
    clearFiltersHref?: string;
    onClearSearch: () => void;
    filteredTitle?: string;
    searchIllustration?: Illustration;
    searchDarkIllustration?: Illustration;
    blankSlate?: AdminListBlankSlate;
};

type AdminListBlankSlate = {
    title: string;
    description: string;
    illustration: Illustration;
    darkIllustration?: Illustration;
};

type AdminListEmptyStateLayoutProperties = {
    illustration: Illustration;
    darkIllustration?: Illustration;
    title: string;
    children?: ReactNode;
};

const actionClassName =
    'cursor-pointer rounded font-semibold text-blue-600 underline outline-none transition-default hover:text-blue-700 focus-visible:ring-3 focus-visible:ring-blue-600/50 dark:text-dark-blue-400 dark:hover:text-dark-blue-500';

export function AdminListEmptyState({
    noun,
    search,
    hasFilters,
    clearFiltersHref,
    onClearSearch,
    filteredTitle = `No ${noun} match these filters`,
    searchIllustration = NoDelegatesFoundIllustration,
    searchDarkIllustration = searchIllustration === NoDelegatesFoundIllustration
        ? NoDelegatesFoundDarkIllustration
        : undefined,
    blankSlate,
}: AdminListEmptyStateProperties) {
    if (hasFilters) {
        return (
            <AdminListEmptyStateLayout
                illustration={NoMatchingFiltersIllustration}
                darkIllustration={NoMatchingFiltersDarkIllustration}
                title={filteredTitle}
            >
                <p className="text-gray-700 dark:text-dark-200">
                    Try changing or clearing your filters.
                    {clearFiltersHref !== undefined && (
                        <>
                            {' '}
                            <Link
                                href={clearFiltersHref}
                                preserveState
                                preserveScroll
                                className={actionClassName}
                            >
                                Clear filters
                            </Link>
                        </>
                    )}
                </p>
            </AdminListEmptyStateLayout>
        );
    }

    if (search === '' && blankSlate !== undefined) {
        return (
            <AdminListEmptyStateLayout
                illustration={blankSlate.illustration}
                darkIllustration={blankSlate.darkIllustration}
                title={blankSlate.title}
            >
                <p className="text-gray-700 dark:text-dark-200">
                    {blankSlate.description}
                </p>
            </AdminListEmptyStateLayout>
        );
    }

    return (
        <AdminListEmptyStateLayout
            illustration={searchIllustration}
            darkIllustration={searchDarkIllustration}
            title={`No ${noun} found`}
        >
            {search !== '' && (
                <p className="break-words text-gray-700 dark:text-dark-200">
                    No {noun} match "{search}".{' '}
                    <button
                        type="button"
                        onClick={onClearSearch}
                        className={actionClassName}
                    >
                        Clear search
                    </button>
                </p>
            )}
        </AdminListEmptyStateLayout>
    );
}

function AdminListEmptyStateLayout({
    illustration: IllustrationComponent,
    darkIllustration: DarkIllustrationComponent,
    title,
    children,
}: AdminListEmptyStateLayoutProperties) {
    return (
        <div className="flex flex-col items-center gap-2 text-center text-sm leading-5">
            <div className={cn(DarkIllustrationComponent && 'dark:hidden')}>
                <IllustrationComponent aria-hidden="true" />
            </div>
            {DarkIllustrationComponent && (
                <div className="hidden dark:block">
                    <DarkIllustrationComponent aria-hidden="true" />
                </div>
            )}
            <div className="flex flex-col gap-0.5">
                <p className="font-semibold text-gray-900 dark:text-dark-50">
                    {title}
                </p>
                {children}
            </div>
        </div>
    );
}
