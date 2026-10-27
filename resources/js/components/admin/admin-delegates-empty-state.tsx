import { Link } from '@inertiajs/react';
import NoDelegatesFoundIllustration from '@/../images/no-delegates-found.svg?react';
import NoMatchingFiltersIllustration from '@/../images/no-published-release.svg?react';

type AdminDelegatesEmptyStateProperties = {
    search: string;
    hasFilters: boolean;
    clearFiltersHref: string;
    onClearSearch: () => void;
};

const actionClassName =
    'cursor-pointer rounded font-semibold text-blue-600 underline outline-none transition-default hover:text-blue-700 focus-visible:ring-3 focus-visible:ring-blue-600/50';

export function AdminDelegatesEmptyState({
    search,
    hasFilters,
    clearFiltersHref,
    onClearSearch,
}: AdminDelegatesEmptyStateProperties) {
    if (hasFilters) {
        return (
            <div className="flex flex-col items-center gap-2 text-center text-sm leading-5">
                <NoMatchingFiltersIllustration aria-hidden="true" />
                <div className="flex flex-col gap-0.5">
                    <p className="font-semibold text-gray-900">
                        No delegates match these filters
                    </p>
                    <p className="text-gray-700">
                        Try changing or clearing your filters.{' '}
                        <Link
                            href={clearFiltersHref}
                            preserveState
                            preserveScroll
                            className={actionClassName}
                        >
                            Clear filters
                        </Link>
                    </p>
                </div>
            </div>
        );
    }

    return (
        <div className="flex flex-col items-center gap-2 text-center text-sm leading-5">
            <NoDelegatesFoundIllustration aria-hidden="true" />
            <div className="flex flex-col gap-0.5">
                <p className="font-semibold text-gray-900">
                    No delegates found
                </p>
                {search !== '' && (
                    <p className="break-words text-gray-700">
                        No delegates match "{search}".{' '}
                        <button
                            type="button"
                            onClick={onClearSearch}
                            className={actionClassName}
                        >
                            Clear search
                        </button>
                    </p>
                )}
            </div>
        </div>
    );
}
