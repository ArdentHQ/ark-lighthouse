import { Link, router } from '@inertiajs/react';
import {
    Select,
    SelectContent,
    SelectItem,
    SelectTrigger,
    SelectValue,
} from '@/components/ui/select';
import { cn, formatNumber } from '@/lib/utils';

type StatusTabsProperties<Tab extends string> = {
    label: string;
    tabs: Tab[];
    labels: Record<Tab, string>;
    counts: Record<Tab, number>;
    activeTab: Tab;
    urlFor: (tab: Tab) => string;
};

type StatusTabLinkProperties = {
    href: string;
    label: string;
    count: number;
    isActive: boolean;
};

export function StatusTabs<Tab extends string>({
    label,
    tabs,
    labels,
    counts,
    activeTab,
    urlFor,
}: StatusTabsProperties<Tab>) {
    const handleValueChange = (value: string) => {
        router.get(
            urlFor(value as Tab),
            {},
            { preserveState: true, preserveScroll: true },
        );
    };

    return (
        <div className="bg-gray-200 px-4 py-3 md:px-6 md:py-2 dark:bg-dark-950">
            <nav aria-label={label} className="max-md:hidden">
                <ul className="flex gap-1">
                    {tabs.map((tab) => (
                        <li key={tab}>
                            <StatusTabLink
                                href={urlFor(tab)}
                                label={labels[tab]}
                                count={counts[tab]}
                                isActive={tab === activeTab}
                            />
                        </li>
                    ))}
                </ul>
            </nav>

            <Select value={activeTab} onValueChange={handleValueChange}>
                <SelectTrigger
                    aria-label={label}
                    className="h-auto w-full cursor-pointer rounded border-gray-400 bg-white py-2 pr-2 pl-4 text-sm leading-5 text-gray-900 shadow-none focus-visible:ring-3 focus-visible:ring-blue-600/50 md:hidden dark:border-dark-700 dark:bg-dark-900 dark:text-dark-50 [&_svg]:mx-1 [&_svg]:size-3 [&_svg]:text-gray-700 [&_svg]:opacity-100 dark:[&_svg]:text-dark-200"
                >
                    <SelectValue />
                </SelectTrigger>
                <SelectContent className="rounded-lg border-gray-300 bg-white dark:border-dark-700 dark:bg-dark-900">
                    {tabs.map((tab) => (
                        <SelectItem
                            key={tab}
                            value={tab}
                            className="cursor-pointer rounded px-3 py-2 text-gray-700 transition-default focus:bg-gray-100 focus:text-gray-700 data-[state=checked]:bg-blue-100 data-[state=checked]:text-blue-600 dark:text-dark-200 dark:focus:bg-dark-800 dark:focus:text-dark-50 dark:data-[state=checked]:bg-dark-blue-800 dark:data-[state=checked]:text-dark-blue-400 [&>span:first-child]:hidden"
                        >
                            {labels[tab]} {formatNumber(counts[tab])}
                        </SelectItem>
                    ))}
                </SelectContent>
            </Select>
        </div>
    );
}

function StatusTabLink({
    href,
    label,
    count,
    isActive,
}: StatusTabLinkProperties) {
    return (
        <Link
            href={href}
            preserveState
            preserveScroll
            aria-current={isActive ? 'page' : undefined}
            className={cn(
                'flex cursor-pointer items-center gap-1 rounded-lg px-3 py-1 text-base leading-6 font-semibold whitespace-nowrap outline-none transition-default focus-visible:ring-3 focus-visible:ring-blue-600/50',
                isActive
                    ? 'bg-white text-gray-900 dark:bg-dark-700 dark:text-dark-50'
                    : 'text-gray-700 hover:bg-gray-300 hover:text-gray-900 dark:text-dark-200 dark:hover:bg-dark-700/60 dark:hover:text-dark-50',
            )}
        >
            {label}
            <span
                className={
                    isActive
                        ? 'text-gray-900 dark:text-dark-50'
                        : 'text-gray-500 dark:text-dark-500'
                }
            >
                {formatNumber(count)}
            </span>
        </Link>
    );
}
