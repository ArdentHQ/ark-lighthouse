import { Link, router } from '@inertiajs/react';
import {
    Select,
    SelectContent,
    SelectItem,
    SelectTrigger,
    SelectValue,
} from '@/components/ui/select';
import { cn, formatNumber } from '@/lib/utils';
import type {
    DelegateStatus,
    DelegateStatusCounts,
    DelegatesQuery,
    DelegatesRoute,
} from '@/types';

type StatusTab = DelegateStatus | 'all';

type DelegatesStatusTabsProperties = {
    status: DelegateStatus | null;
    statusCounts: DelegateStatusCounts;
    route: DelegatesRoute;
    query: DelegatesQuery;
};

type StatusTabLinkProperties = {
    tab: StatusTab;
    count: number;
    isActive: boolean;
    route: DelegatesRoute;
    query: DelegatesQuery;
};

const tabs: StatusTab[] = ['all', 'active', 'standby', 'resigned'];

const labels: Record<StatusTab, string> = {
    all: 'All',
    active: 'Active',
    standby: 'Standby',
    resigned: 'Resigned',
};

function statusUrl(
    tab: StatusTab,
    route: DelegatesRoute,
    query: DelegatesQuery,
): string {
    return route.url({
        query: { ...query, status: tab === 'all' ? undefined : tab },
    });
}

export function DelegatesStatusTabs({
    status,
    statusCounts,
    route,
    query,
}: DelegatesStatusTabsProperties) {
    const activeTab: StatusTab = status ?? 'all';

    const handleValueChange = (value: string) => {
        router.get(
            statusUrl(value as StatusTab, route, query),
            {},
            { preserveState: true, preserveScroll: true },
        );
    };

    return (
        <div className="bg-gray-200 px-4 py-3 md:px-6 md:py-2">
            <nav aria-label="Delegate status" className="max-md:hidden">
                <ul className="flex gap-1">
                    {tabs.map((tab) => (
                        <li key={tab}>
                            <StatusTabLink
                                tab={tab}
                                count={statusCounts[tab]}
                                isActive={tab === activeTab}
                                route={route}
                                query={query}
                            />
                        </li>
                    ))}
                </ul>
            </nav>

            <Select value={activeTab} onValueChange={handleValueChange}>
                <SelectTrigger
                    aria-label="Delegate status"
                    className="h-auto w-full cursor-pointer rounded border-gray-400 bg-white py-2 pr-2 pl-4 text-sm leading-5 text-gray-900 shadow-none focus-visible:ring-3 focus-visible:ring-blue-600/50 md:hidden dark:bg-white dark:hover:bg-white [&_svg]:mx-1 [&_svg]:size-3 [&_svg]:text-gray-700 [&_svg]:opacity-100"
                >
                    <SelectValue />
                </SelectTrigger>
                <SelectContent className="rounded-lg border-gray-300 bg-white">
                    {tabs.map((tab) => (
                        <SelectItem
                            key={tab}
                            value={tab}
                            className="cursor-pointer rounded px-3 py-2 text-gray-700 transition-default focus:bg-gray-100 focus:text-gray-700 data-[state=checked]:bg-blue-100 data-[state=checked]:text-blue-600 [&>span:first-child]:hidden"
                        >
                            {labels[tab]} {formatNumber(statusCounts[tab])}
                        </SelectItem>
                    ))}
                </SelectContent>
            </Select>
        </div>
    );
}

function StatusTabLink({
    tab,
    count,
    isActive,
    route,
    query,
}: StatusTabLinkProperties) {
    return (
        <Link
            href={statusUrl(tab, route, query)}
            preserveState
            preserveScroll
            aria-current={isActive ? 'page' : undefined}
            className={cn(
                'flex cursor-pointer items-center gap-1 rounded-lg px-3 py-1 text-base leading-6 font-semibold whitespace-nowrap outline-none transition-default focus-visible:ring-3 focus-visible:ring-blue-600/50',
                isActive
                    ? 'bg-white text-gray-900'
                    : 'text-gray-700 hover:bg-white/60 hover:text-gray-900',
            )}
        >
            {labels[tab]}
            <span className={isActive ? 'text-gray-900' : 'text-gray-500'}>
                {formatNumber(count)}
            </span>
        </Link>
    );
}
