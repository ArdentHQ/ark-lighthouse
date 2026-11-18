import { useState } from 'react';
import ArrowDownIcon from '@/../images/icons/arrow-down.svg?react';
import UserGroupIcon from '@/../images/icons/user-group.svg?react';
import { ClaimedDelegateActionsMenu } from '@/components/dashboard/claimed-delegate-actions-menu';
import { DelegateVersionBadge } from '@/components/dashboard/delegate-version-badge';
import { DelegateCard } from '@/components/delegates/delegate-card';
import { DelegateCardField } from '@/components/delegates/delegate-card-field';
import { DelegateName } from '@/components/delegates/delegate-name';
import { DelegateRowSeparator } from '@/components/delegates/delegate-row-separator';
import { DelegateStatusBadge } from '@/components/delegates/delegate-status-badge';
import { DelegateTable } from '@/components/delegates/delegate-table';
import { DelegateTableHead } from '@/components/delegates/delegate-table-head';
import { DelegateUnclaimPanel } from '@/components/delegates/delegate-unclaim-panel';
import { useNetworkTerms } from '@/hooks/use-network-terms';
import { capitalise, cn, formatRank } from '@/lib/utils';
import type { ClaimedDelegate, SortDirection } from '@/types';

type MyDelegatesTableProperties = {
    delegates: ClaimedDelegate[];
    latestVersion: string | null;
    /** Reopens the hidden upgrade so its confirmations can be removed. */
    onEditConfirmations?: () => void;
};

type MyDelegatesRowProperties = {
    delegate: ClaimedDelegate;
    latestVersion: string | null;
    onUnclaim: () => void;
};

function sortByRank(
    delegates: ClaimedDelegate[],
    direction: SortDirection,
): ClaimedDelegate[] {
    const ranked = delegates.filter((delegate) => delegate.rank !== null);
    const unranked = delegates.filter((delegate) => delegate.rank === null);
    const sign = direction === 'asc' ? 1 : -1;

    return [
        ...ranked.toSorted(
            (first, second) => sign * ((first.rank ?? 0) - (second.rank ?? 0)),
        ),
        ...unranked,
    ];
}

function MyDelegatesTableRow({
    delegate,
    latestVersion,
    onUnclaim,
}: MyDelegatesRowProperties) {
    return (
        <tr className="group relative isolate">
            <td className="py-3 pl-6 text-gray-700 dark:text-dark-200">
                <span
                    aria-hidden="true"
                    className="absolute inset-x-1.5 inset-y-1 -z-10 rounded bg-gray-100 opacity-0 transition-default group-hover:opacity-100 dark:bg-dark-800"
                />
                <DelegateRowSeparator className="absolute inset-x-6 bottom-0 group-last:hidden" />
                {formatRank(delegate.rank)}
            </td>
            <td className="py-3 pr-4 text-gray-900 dark:text-dark-50">
                <DelegateName delegate={delegate} className="block truncate" />
            </td>
            <td className="py-3">
                <DelegateStatusBadge status={delegate.status} />
            </td>
            <td className="py-3">
                <DelegateVersionBadge
                    version={delegate.confirmed_version}
                    latestVersion={latestVersion}
                />
            </td>
            <td className="py-3 pr-6">
                <div className="flex justify-end">
                    <ClaimedDelegateActionsMenu
                        delegate={delegate}
                        onUnclaim={onUnclaim}
                    />
                </div>
            </td>
        </tr>
    );
}

function MyDelegatesCard({
    delegate,
    latestVersion,
    onUnclaim,
}: MyDelegatesRowProperties) {
    return (
        <DelegateCard
            className="rounded-lg"
            headerClassName="max-sm:py-3"
            title={
                <span className="flex min-w-0 items-center gap-3">
                    {delegate.rank !== null && (
                        <span className="border-r border-gray-300 pr-3 text-gray-700 dark:border-dark-700 dark:text-dark-200">
                            #{formatRank(delegate.rank)}
                        </span>
                    )}
                    <span className="truncate text-gray-900 dark:text-dark-50">
                        <DelegateName delegate={delegate} />
                    </span>
                </span>
            }
            action={
                <ClaimedDelegateActionsMenu
                    delegate={delegate}
                    onUnclaim={onUnclaim}
                />
            }
        >
            <dl className="grid gap-4 px-4 pt-3 pb-4 sm:grid-cols-2 sm:gap-3">
                <DelegateCardField
                    label="Status"
                    labelClassName="text-sm leading-5"
                >
                    <DelegateStatusBadge status={delegate.status} />
                </DelegateCardField>
                <DelegateCardField
                    label="Current version"
                    labelClassName="text-sm leading-5"
                >
                    <DelegateVersionBadge
                        version={delegate.confirmed_version}
                        latestVersion={latestVersion}
                    />
                </DelegateCardField>
            </dl>
        </DelegateCard>
    );
}

export function MyDelegatesTable({
    delegates,
    latestVersion,
    onEditConfirmations,
}: MyDelegatesTableProperties) {
    const terms = useNetworkTerms();
    const [direction, setDirection] = useState<SortDirection>('asc');
    const [unclaimingDelegate, setUnclaimingDelegate] =
        useState<ClaimedDelegate | null>(null);

    const sortedDelegates = sortByRank(delegates, direction);
    const nextDirection: SortDirection = direction === 'asc' ? 'desc' : 'asc';

    function handleToggleDirection(): void {
        setDirection(nextDirection);
    }

    return (
        <section
            aria-labelledby="my-delegates-heading"
            className="flex flex-col gap-3 border-y border-gray-300 bg-white px-6 py-4 sm:rounded-xl sm:border-x sm:px-4 sm:pt-3 md:gap-0 md:overflow-hidden md:p-0 dark:border-dark-700 dark:bg-dark-900"
        >
            <div className="flex items-center justify-between gap-2 md:px-4 md:py-2">
                <h2
                    id="my-delegates-heading"
                    className="flex items-center gap-2 text-base leading-6 font-semibold text-gray-900 md:text-lg md:leading-7.5 dark:text-dark-50"
                >
                    <span className="flex size-4 items-center justify-center md:size-5">
                        <UserGroupIcon
                            aria-hidden="true"
                            className="w-full text-blue-600 dark:text-dark-blue-500 dark:[&_[fill-rule]]:fill-dark-blue-800"
                        />
                    </span>
                    My {terms.plural}
                </h2>
                {onEditConfirmations !== undefined && (
                    <button
                        type="button"
                        onClick={onEditConfirmations}
                        className="cursor-pointer rounded text-sm leading-5 font-semibold text-blue-600 outline-none hover:text-blue-700 focus-visible:ring-3 focus-visible:ring-blue-600/50 dark:text-dark-blue-400 dark:hover:text-dark-blue-300"
                    >
                        Edit confirmations
                    </button>
                )}
            </div>

            <DelegateTable className="max-md:hidden">
                <DelegateTableHead rowClassName="border-b">
                    <th
                        scope="col"
                        aria-sort={
                            direction === 'asc' ? 'ascending' : 'descending'
                        }
                        className="w-25.5 py-2 pl-6 font-semibold"
                    >
                        <button
                            type="button"
                            onClick={handleToggleDirection}
                            aria-label={`Sort by rank, ${nextDirection === 'asc' ? 'ascending' : 'descending'}`}
                            className="-ml-1 inline-flex cursor-pointer items-center gap-1 rounded px-1 outline-none transition-default hover:bg-gray-200 focus-visible:ring-3 focus-visible:ring-blue-600/50 dark:hover:bg-dark-800"
                        >
                            Rank
                            <span className="flex shrink-0 p-1 text-gray-700 dark:text-dark-200">
                                <ArrowDownIcon
                                    aria-hidden="true"
                                    className={cn(
                                        direction === 'asc' && 'rotate-180',
                                    )}
                                />
                            </span>
                        </button>
                    </th>
                    <th scope="col" className="py-2 font-semibold">
                        {capitalise(terms.singular)}
                    </th>
                    <th scope="col" className="w-[20%] py-2 font-semibold">
                        Status
                    </th>
                    <th scope="col" className="w-[24%] py-2 font-semibold">
                        Current version
                    </th>
                    <th
                        scope="col"
                        className="w-24 py-2 pr-6 text-right font-semibold"
                    >
                        Action
                    </th>
                </DelegateTableHead>
                <tbody>
                    {sortedDelegates.map((delegate) => (
                        <MyDelegatesTableRow
                            key={delegate.address}
                            delegate={delegate}
                            latestVersion={latestVersion}
                            onUnclaim={() => setUnclaimingDelegate(delegate)}
                        />
                    ))}
                </tbody>
            </DelegateTable>

            <div className="h-1 max-md:hidden" />

            <ul className="flex flex-col gap-3 md:hidden">
                {sortedDelegates.map((delegate) => (
                    <MyDelegatesCard
                        key={delegate.address}
                        delegate={delegate}
                        latestVersion={latestVersion}
                        onUnclaim={() => setUnclaimingDelegate(delegate)}
                    />
                ))}
            </ul>

            <DelegateUnclaimPanel
                delegate={unclaimingDelegate}
                onClose={() => setUnclaimingDelegate(null)}
            />
        </section>
    );
}
