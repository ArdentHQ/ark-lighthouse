import { Link, router } from '@inertiajs/react';
import { ChevronsLeft, ChevronsRight } from 'lucide-react';
import ChevronDownIcon from '@/../images/icons/chevron-down.svg?react';
import {
    Select,
    SelectContent,
    SelectItem,
    SelectTrigger,
    SelectValue,
} from '@/components/ui/select';
import { cn } from '@/lib/utils';
import type { Delegate, PaginatedResource, SortDirection } from '@/types';
import { home } from '@/routes';

type DelegatesPaginationProperties = {
    delegates: PaginatedResource<Delegate>;
    perPageOptions: number[];
    direction: SortDirection;
    search: string;
};

type DelegatesPaginationLinkProperties = {
    href: string | null;
    label: string;
    className?: string;
    children: React.ReactNode;
};

export function DelegatesPagination({
    delegates,
    perPageOptions,
    direction,
    search,
}: DelegatesPaginationProperties) {
    const { current_page: currentPage, last_page: lastPage } = delegates.meta;

    const isFirstPage = currentPage === 1;
    const isLastPage = currentPage === lastPage;
    const fitsOnSmallestPage =
        delegates.meta.total <= Math.min(...perPageOptions);

    const handlePerPageChange = (value: string) => {
        router.get(
            home.url({
                query: {
                    per_page: value,
                    direction,
                    search: search || undefined,
                },
            }),
            {},
            { preserveScroll: true },
        );
    };

    return (
        <nav
            aria-label="Delegates pagination"
            className="flex flex-col gap-3 sm:flex-row sm:items-center sm:justify-between"
        >
            <div className="flex items-center justify-center gap-2 text-sm leading-5 font-medium text-gray-700">
                <span id="delegates-per-page-label">Show</span>
                <Select
                    value={String(delegates.meta.per_page)}
                    onValueChange={handlePerPageChange}
                    disabled={fitsOnSmallestPage}
                >
                    <SelectTrigger
                        aria-labelledby="delegates-per-page-label delegates-per-page-suffix"
                        className="h-auto cursor-pointer gap-2 rounded border-gray-300 bg-white py-1 pr-1 pl-3 leading-5 font-normal text-gray-700 shadow-none focus-visible:border-gray-300 focus-visible:ring-3 focus-visible:ring-blue-600/50 disabled:cursor-not-allowed disabled:bg-gray-100 disabled:text-gray-500 disabled:opacity-100 dark:bg-white dark:hover:bg-white dark:disabled:bg-gray-100 [&_svg]:mx-1.5 [&_svg]:size-3 [&_svg]:text-gray-700 [&_svg]:opacity-100 disabled:[&_svg]:text-gray-500"
                    >
                        <SelectValue />
                    </SelectTrigger>
                    <SelectContent
                        side="top"
                        className="min-w-0 rounded-lg border-gray-300 bg-white"
                    >
                        {perPageOptions.map((option) => (
                            <SelectItem
                                key={option}
                                value={String(option)}
                                className="cursor-pointer justify-center rounded px-3 py-2 text-gray-700 transition-default focus:bg-gray-100 focus:text-gray-700 data-[state=checked]:bg-blue-100 data-[state=checked]:text-blue-600 [&>span:first-child]:hidden"
                            >
                                {option}
                            </SelectItem>
                        ))}
                    </SelectContent>
                </Select>
                <span id="delegates-per-page-suffix">Records</span>
            </div>

            <div className="grid grid-cols-4 gap-2 sm:flex sm:items-center">
                <DelegatesPaginationLink
                    href={isFirstPage ? null : delegates.links.first}
                    label="First page"
                    className="max-sm:order-2"
                >
                    <span className="md:hidden">
                        <ChevronsLeft
                            aria-hidden="true"
                            strokeWidth={3}
                            className="size-4"
                        />
                    </span>
                    <span aria-hidden="true" className="max-md:hidden">
                        First
                    </span>
                </DelegatesPaginationLink>
                <DelegatesPaginationLink
                    href={delegates.links.prev}
                    label="Previous page"
                    className="max-sm:order-3"
                >
                    <ChevronDownIcon aria-hidden="true" className="rotate-90" />
                </DelegatesPaginationLink>
                <span className="col-span-4 rounded bg-blue-100 px-3 py-2 text-center text-base leading-5 font-semibold text-blue-600 max-sm:order-1">
                    Page {currentPage} of {lastPage}
                </span>
                <DelegatesPaginationLink
                    href={delegates.links.next}
                    label="Next page"
                    className="max-sm:order-4"
                >
                    <ChevronDownIcon
                        aria-hidden="true"
                        className="-rotate-90"
                    />
                </DelegatesPaginationLink>
                <DelegatesPaginationLink
                    href={isLastPage ? null : delegates.links.last}
                    label="Last page"
                    className="max-sm:order-5"
                >
                    <span className="md:hidden">
                        <ChevronsRight
                            aria-hidden="true"
                            strokeWidth={3}
                            className="size-4"
                        />
                    </span>
                    <span aria-hidden="true" className="max-md:hidden">
                        Last
                    </span>
                </DelegatesPaginationLink>
            </div>
        </nav>
    );
}

function DelegatesPaginationLink({
    href,
    label,
    className,
    children,
}: DelegatesPaginationLinkProperties) {
    const baseClassName =
        'flex min-h-9 items-center justify-center rounded px-3 py-2 text-base leading-5 font-semibold';

    if (href === null) {
        return (
            <span
                aria-disabled="true"
                aria-label={label}
                className={cn(
                    baseClassName,
                    'cursor-not-allowed bg-gray-200 text-gray-500',
                    className,
                )}
            >
                {children}
            </span>
        );
    }

    return (
        <Link
            href={href}
            preserveScroll
            aria-label={label}
            className={cn(
                baseClassName,
                'cursor-pointer bg-blue-100 text-blue-600 outline-none transition-default hover:bg-blue-700 hover:text-white focus-visible:ring-3 focus-visible:ring-blue-600/50',
                className,
            )}
        >
            {children}
        </Link>
    );
}
