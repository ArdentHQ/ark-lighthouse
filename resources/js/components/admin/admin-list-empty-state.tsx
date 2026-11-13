import { Link } from '@inertiajs/react';
import type { ComponentType, ReactNode, SVGProps } from 'react';
import NoDelegatesFoundIllustration from '@/../images/no-delegates-found.svg?react';
import NoMatchingFiltersIllustration from '@/../images/no-published-release.svg?react';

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
    title: string;
    children?: ReactNode;
};

const actionClassName =
    'cursor-pointer rounded font-semibold text-blue-600 underline outline-none transition-default hover:text-blue-700 focus-visible:ring-3 focus-visible:ring-blue-600/50';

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
    title,
    children,
}: AdminListEmptyStateLayoutProperties) {
    return (
        <div className="flex flex-col items-center gap-2 text-center text-sm leading-5">
            <IllustrationComponent aria-hidden="true" />
            <div className="flex flex-col gap-0.5">
                <p className="font-semibold text-gray-900 dark:text-dark-50">
                    {title}
                </p>
                {children}
            </div>
        </div>
    );
}
