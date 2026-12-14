import { Link } from '@inertiajs/react';
import ArrowDownIcon from '@/../images/icons/arrow-down.svg?react';
import { cn, DEFAULT_SORT_DIRECTION, withoutDefaults } from '@/lib/utils';
import type { ListQuery, ListRoute, SortDirection } from '@/types';

type DelegateRankHeaderProperties = React.ComponentPropsWithoutRef<'th'> & {
    direction: SortDirection;
    route: ListRoute;
    query: ListQuery;
};

export function DelegateRankHeader({
    direction,
    route,
    query,
    className,
    ...properties
}: DelegateRankHeaderProperties) {
    const nextDirection: SortDirection = direction === 'asc' ? 'desc' : 'asc';

    return (
        <th
            scope="col"
            aria-sort={direction === 'asc' ? 'ascending' : 'descending'}
            className={cn('py-2 pl-6 font-semibold', className)}
            {...properties}
        >
            <Link
                href={route.url({
                    query: withoutDefaults(
                        { ...query, direction: nextDirection },
                        { direction: DEFAULT_SORT_DIRECTION },
                    ),
                })}
                preserveScroll
                aria-label={`Sort by rank, ${nextDirection === 'asc' ? 'ascending' : 'descending'}`}
                className="-ml-1 inline-flex cursor-pointer items-center gap-1 rounded px-1 outline-none transition-default hover:bg-gray-200 focus-visible:ring-3 focus-visible:ring-blue-600/50 dark:hover:bg-dark-800"
            >
                Rank
                <span className="flex shrink-0 p-1 text-gray-700 dark:text-dark-200">
                    <ArrowDownIcon
                        aria-hidden="true"
                        className={cn(direction === 'asc' && 'rotate-180')}
                    />
                </span>
            </Link>
        </th>
    );
}
