import { Link } from '@inertiajs/react';
import arrowDownIcon from '@/../images/icons/arrow-down.svg';
import infoIcon from '@/../images/icons/info.svg';
import { DelegateAddress } from '@/components/home/delegate-address';
import { DelegateClaimBadge } from '@/components/home/delegate-claim-badge';
import { DelegateStatusBadge } from '@/components/home/delegate-status-badge';
import { DelegatesPagination } from '@/components/home/delegates-pagination';
import { DelegatesSearch } from '@/components/home/delegates-search';
import {
    Tooltip,
    TooltipContent,
    TooltipTrigger,
} from '@/components/ui/tooltip';
import { cn, formatNumber } from '@/lib/utils';
import type { Delegate, PaginatedResource, SortDirection } from '@/types';
import { home } from '@/routes';
import { show as showDelegateClaim } from '@/routes/delegates/claim';

type DelegatesTableProperties = {
    delegates: PaginatedResource<Delegate>;
    perPageOptions: number[];
    direction: SortDirection;
    search: string;
};

type DelegatesTableHeaderProperties = {
    perPage: number;
    direction: SortDirection;
    search: string;
};

type DelegatesEmptyStateProperties = {
    search: string;
};

type DelegatesTableRowProperties = {
    delegate: Delegate;
};

type DelegateCardProperties = {
    delegate: Delegate;
};

type DelegateClaimButtonProperties = {
    delegate: Delegate;
};

type DelegateCardFieldProperties = {
    label: string;
    className?: string;
    children: React.ReactNode;
};

export function DelegatesTable({
    delegates,
    perPageOptions,
    direction,
    search,
}: DelegatesTableProperties) {
    const total = delegates.meta.total;
    const isEmpty = delegates.data.length === 0;
    const delegatesLabel = total === 1 ? 'delegate' : 'delegates';

    return (
        <section
            aria-labelledby="delegates-heading"
            className="flex flex-col gap-3 rounded-lg border border-gray-300 bg-white p-2 md:rounded-xl"
        >
            <DelegatesSearch
                search={search}
                perPage={delegates.meta.per_page}
                direction={direction}
            />

            <div className="flex flex-col gap-2 md:gap-0 md:rounded-lg md:border md:border-gray-300">
                <h2
                    id="delegates-heading"
                    className="px-2 text-sm leading-5 font-medium text-gray-700 md:px-6 md:py-2"
                >
                    {search === ''
                        ? `All ${formatNumber(total)} ${delegatesLabel}`
                        : `${formatNumber(total)} ${delegatesLabel} found`}
                </h2>

                <table className="w-full table-fixed border-collapse text-sm leading-5 font-semibold max-md:hidden">
                    <DelegatesTableHeader
                        perPage={delegates.meta.per_page}
                        direction={direction}
                        search={search}
                    />
                    <tbody>
                        {isEmpty && (
                            <tr>
                                <td colSpan={6} className="px-6 py-3">
                                    <DelegatesEmptyState search={search} />
                                </td>
                            </tr>
                        )}
                        {delegates.data.map((delegate) => (
                            <DelegatesTableRow
                                key={delegate.address}
                                delegate={delegate}
                            />
                        ))}
                    </tbody>
                </table>

                {isEmpty && (
                    <div className="py-3 md:hidden">
                        <DelegatesEmptyState search={search} />
                    </div>
                )}

                <ul className="flex flex-col gap-3 md:hidden">
                    {delegates.data.map((delegate) => (
                        <DelegateCard
                            key={delegate.address}
                            delegate={delegate}
                        />
                    ))}
                </ul>

                <div className="border-t border-gray-300 px-2 pt-3 pb-2 max-md:-mx-2 max-md:mt-1 md:px-6 md:pb-4">
                    <DelegatesPagination
                        delegates={delegates}
                        perPageOptions={perPageOptions}
                        direction={direction}
                        search={search}
                    />
                </div>
            </div>
        </section>
    );
}

function DelegatesTableHeader({
    perPage,
    direction,
    search,
}: DelegatesTableHeaderProperties) {
    const nextDirection: SortDirection = direction === 'asc' ? 'desc' : 'asc';

    return (
        <thead className="bg-gray-100 text-left text-gray-700">
            <tr className="border-y border-gray-300">
                <th
                    scope="col"
                    aria-sort={direction === 'asc' ? 'ascending' : 'descending'}
                    className="w-25.5 py-2 pl-6 font-semibold"
                >
                    <Link
                        href={home({
                            query: {
                                per_page: perPage,
                                direction: nextDirection,
                                search: search || undefined,
                            },
                        })}
                        preserveScroll
                        aria-label={`Sort by rank, ${nextDirection === 'asc' ? 'ascending' : 'descending'}`}
                        className="-ml-1 inline-flex cursor-pointer items-center gap-1 rounded px-1 outline-none transition-default hover:bg-gray-200 focus-visible:ring-3 focus-visible:ring-blue-600/50"
                    >
                        Rank
                        <span className="flex shrink-0 p-1">
                            <img
                                src={arrowDownIcon}
                                alt=""
                                width={12}
                                height={12}
                                className={cn(
                                    direction === 'asc' && 'rotate-180',
                                )}
                            />
                        </span>
                    </Link>
                </th>
                <th scope="col" className="py-2 font-semibold lg:w-44">
                    Delegate
                </th>
                <th
                    scope="col"
                    className="w-36 py-2 font-semibold lg:w-40 xl:w-47"
                >
                    Status
                </th>
                <th
                    scope="col"
                    className="w-62 py-2 font-semibold max-lg:hidden xl:w-82"
                >
                    Address
                </th>
                <th scope="col" className="w-36 py-2 font-semibold lg:w-auto">
                    <span className="inline-flex items-center gap-2">
                        Claim
                        <Tooltip>
                            <TooltipTrigger
                                aria-label="About claim status"
                                className="flex cursor-pointer rounded-full outline-none focus-visible:ring-3 focus-visible:ring-blue-600/50"
                            >
                                <img
                                    src={infoIcon}
                                    alt=""
                                    width={20}
                                    height={20}
                                />
                            </TooltipTrigger>
                            <TooltipContent>
                                Claimed delegates have proven ownership in ARK
                                Lighthouse.
                            </TooltipContent>
                        </Tooltip>
                    </span>
                </th>
                <th
                    scope="col"
                    className="w-24 py-2 pr-6 text-right font-semibold lg:w-30"
                >
                    Action
                </th>
            </tr>
        </thead>
    );
}

function DelegatesTableRow({ delegate }: DelegatesTableRowProperties) {
    return (
        <tr className="group relative isolate">
            <td className="py-3 pl-6 align-top text-gray-700">
                <span
                    aria-hidden="true"
                    className="absolute inset-x-1.5 inset-y-1 -z-10 rounded bg-gray-100 opacity-0 transition-default group-hover:opacity-100"
                />
                <span
                    aria-hidden="true"
                    className="absolute inset-x-6 bottom-0 h-px bg-[repeating-linear-gradient(to_right,var(--color-gray-300)_0_2px,transparent_2px_4px)] group-last:hidden"
                />
                {formatRank(delegate.rank)}
            </td>
            <td className="py-3 pr-4 align-top text-gray-900">
                <span className="block truncate">{delegate.username}</span>
                <DelegateAddress
                    delegate={delegate}
                    className="text-xs leading-4 text-gray-700 lg:hidden"
                />
            </td>
            <td className="py-3 align-top">
                <DelegateStatusBadge status={delegate.status} />
            </td>
            <td className="py-3 align-top text-gray-700 max-lg:hidden">
                <DelegateAddress
                    delegate={delegate}
                    className="w-50 justify-between"
                />
            </td>
            <td className="py-3 align-top">
                <DelegateClaimBadge isClaimed={delegate.is_claimed} />
            </td>
            <td className="py-3 pr-6 text-right align-top">
                <DelegateClaimButton delegate={delegate} />
            </td>
        </tr>
    );
}

function DelegateCard({ delegate }: DelegateCardProperties) {
    return (
        <li className="overflow-hidden rounded border border-gray-300">
            <div className="flex items-center justify-between gap-2 bg-gray-100 px-4 py-2 text-sm leading-5 font-semibold">
                <span className="truncate text-gray-900">
                    {delegate.rank !== null && (
                        <>
                            <span className="text-gray-700">
                                {formatRank(delegate.rank)}.
                            </span>{' '}
                        </>
                    )}
                    {delegate.username}
                </span>
                <DelegateClaimButton delegate={delegate} />
            </div>
            <dl className="flex flex-col gap-2 px-4 pt-2 pb-4 sm:flex-row sm:items-start sm:justify-between">
                <DelegateCardField label="Address">
                    <DelegateAddress
                        delegate={delegate}
                        className="justify-between text-sm leading-5 font-semibold text-gray-700 sm:gap-6"
                    />
                </DelegateCardField>
                <div className="flex flex-col gap-2 sm:flex-row sm:gap-3">
                    <DelegateCardField label="Status">
                        <DelegateStatusBadge status={delegate.status} />
                    </DelegateCardField>
                    <DelegateCardField label="Claim">
                        <DelegateClaimBadge isClaimed={delegate.is_claimed} />
                    </DelegateCardField>
                </div>
            </dl>
        </li>
    );
}

function DelegatesEmptyState({ search }: DelegatesEmptyStateProperties) {
    return (
        <div className="flex flex-col items-center gap-0.5 text-center text-sm leading-5">
            <p className="font-semibold text-gray-900">No delegates found</p>
            {search !== '' && (
                <p className="font-normal break-words text-gray-700">
                    No delegates match "{search}". Try another name or address.
                </p>
            )}
        </div>
    );
}

function formatRank(rank: number | null): string {
    return rank === null ? '-' : formatNumber(rank);
}

function DelegateCardField({
    label,
    className,
    children,
}: DelegateCardFieldProperties) {
    return (
        <div className={cn('flex flex-col gap-1', className)}>
            <dt className="text-xs leading-4 font-semibold text-gray-700">
                {label}
            </dt>
            <dd className="flex">{children}</dd>
        </div>
    );
}

function DelegateClaimButton({ delegate }: DelegateClaimButtonProperties) {
    return (
        <Link
            href={showDelegateClaim(delegate.username)}
            aria-label={`Claim ${delegate.username}`}
            className="cursor-pointer rounded px-2 py-0.5 text-sm leading-5 font-semibold text-blue-600 outline-none transition-default hover:bg-blue-200 hover:text-blue-700 focus-visible:ring-3 focus-visible:ring-blue-600/50"
        >
            Claim
        </Link>
    );
}
