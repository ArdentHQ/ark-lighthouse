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
    blankSlate?: AdminListBlankSlate;
};

type AdminListBlankSlate = {
    title: string;
    description: string;
    illustration: Illustration;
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
            darkIllustration={
                searchIllustration === NoDelegatesFoundIllustration
                    ? NoDelegatesFoundDarkIllustration
                    : undefined
            }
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
            <IllustrationComponent
                aria-hidden="true"
                className={cn(DarkIllustrationComponent && 'dark:hidden')}
            />
            {DarkIllustrationComponent && (
                <DarkIllustrationComponent
                    aria-hidden="true"
                    className="hidden dark:block"
                />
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
