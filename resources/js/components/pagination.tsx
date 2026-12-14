import { Link, router } from '@inertiajs/react';
import { ChevronsLeft, ChevronsRight } from 'lucide-react';
import { useId } from 'react';
import ChevronDownIcon from '@/../images/icons/chevron-down.svg?react';
import {
    Select,
    SelectContent,
    SelectItem,
    SelectTrigger,
    SelectValue,
} from '@/components/ui/select';
import { scrollToTopOf } from '@/lib/scroll';
import { cn, withoutDefaults } from '@/lib/utils';
import type { ListQuery, ListRoute, PaginatedResource } from '@/types';

type PaginationProperties = {
    label: string;
    resource: PaginatedResource<unknown>;
    perPageOptions: number[];
    defaultPerPage?: number;
    route: ListRoute;
    query: ListQuery;
    scrollTargetId: string;
};

type PaginationLinkProperties = {
    href: string | null;
    label: string;
    className?: string;
    onNavigate: () => void;
    children: React.ReactNode;
};

export function Pagination({
    label,
    resource,
    perPageOptions,
    defaultPerPage,
    route,
    query,
    scrollTargetId,
}: PaginationProperties) {
    const perPageId = useId();
    const { current_page: currentPage, last_page: lastPage } = resource.meta;

    const isFirstPage = currentPage === 1;
    const isLastPage = currentPage === lastPage;
    const fitsOnSmallestPage =
        resource.meta.total <= Math.min(...perPageOptions);

    // Looked up by id, not a ref: visits without preserveState remount the
    // page, so a ref held by this instance is already cleared on success.
    const handleNavigate = () => {
        scrollToTopOf(document.getElementById(scrollTargetId));
    };

    const handlePerPageChange = (value: string) => {
        router.get(
            route.url({
                query: withoutDefaults(
                    { ...query, per_page: Number(value) },
                    { per_page: defaultPerPage },
                ),
            }),
            {},
            { preserveScroll: true, onSuccess: handleNavigate },
        );
    };

    return (
        <nav
            aria-label={label}
            className="flex flex-col gap-3 sm:flex-row sm:items-center sm:justify-between"
        >
            <div className="flex items-center justify-center gap-2 text-sm leading-5 font-medium text-gray-700 dark:text-dark-200">
                <span id={`${perPageId}-label`}>Show</span>
                <Select
                    value={String(resource.meta.per_page)}
                    onValueChange={handlePerPageChange}
                    disabled={fitsOnSmallestPage}
                >
                    <SelectTrigger
                        aria-labelledby={`${perPageId}-label ${perPageId}-suffix`}
                        className="h-auto cursor-pointer gap-2 rounded border-gray-300 bg-white py-1 pr-1 pl-3 leading-5 font-normal text-gray-700 shadow-none focus-visible:border-gray-300 focus-visible:ring-3 focus-visible:ring-blue-600/50 disabled:cursor-not-allowed disabled:bg-gray-100 disabled:text-gray-500 disabled:opacity-100 dark:border-dark-700 dark:bg-transparent dark:text-dark-200 dark:hover:bg-dark-800 dark:disabled:bg-dark-800 dark:disabled:text-dark-500 [&_svg]:mx-1.5 [&_svg]:size-3 [&_svg]:text-gray-700 [&_svg]:opacity-100 disabled:[&_svg]:text-gray-500 dark:[&_svg]:text-dark-200 dark:disabled:[&_svg]:text-dark-500"
                    >
                        <SelectValue />
                    </SelectTrigger>
                    <SelectContent
                        side="top"
                        className="min-w-0 rounded-lg border-gray-300 bg-white dark:border-dark-700 dark:bg-dark-900"
                    >
                        {perPageOptions.map((option) => (
                            <SelectItem
                                key={option}
                                value={String(option)}
                                className="cursor-pointer justify-center rounded px-3 py-2 text-gray-700 transition-default focus:bg-gray-100 focus:text-gray-700 data-[state=checked]:bg-blue-100 data-[state=checked]:text-blue-600 dark:text-dark-200 dark:focus:bg-dark-800 dark:focus:text-dark-50 dark:data-[state=checked]:bg-dark-blue-800 dark:data-[state=checked]:text-dark-blue-400 [&>span:first-child]:hidden"
                            >
                                {option}
                            </SelectItem>
                        ))}
                    </SelectContent>
                </Select>
                <span id={`${perPageId}-suffix`}>Records</span>
            </div>

            <div className="grid grid-cols-4 gap-2 sm:flex sm:items-center">
                <PaginationLink
                    href={isFirstPage ? null : resource.links.first}
                    label="First page"
                    className="max-sm:order-2"
                    onNavigate={handleNavigate}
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
                </PaginationLink>
                <PaginationLink
                    href={resource.links.prev}
                    label="Previous page"
                    className="max-sm:order-3"
                    onNavigate={handleNavigate}
                >
                    <ChevronDownIcon aria-hidden="true" className="rotate-90" />
                </PaginationLink>
                <span className="col-span-4 rounded bg-blue-100 px-3 py-2 text-center text-base leading-5 font-semibold text-blue-600 max-sm:order-1 dark:bg-dark-800 dark:text-dark-50 dark:inset-ring dark:inset-ring-dark-600">
                    Page {currentPage} of {lastPage}
                </span>
                <PaginationLink
                    href={resource.links.next}
                    label="Next page"
                    className="max-sm:order-4"
                    onNavigate={handleNavigate}
                >
                    <ChevronDownIcon
                        aria-hidden="true"
                        className="-rotate-90"
                    />
                </PaginationLink>
                <PaginationLink
                    href={isLastPage ? null : resource.links.last}
                    label="Last page"
                    className="max-sm:order-5"
                    onNavigate={handleNavigate}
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
                </PaginationLink>
            </div>
        </nav>
    );
}

function PaginationLink({
    href,
    label,
    className,
    onNavigate,
    children,
}: PaginationLinkProperties) {
    const baseClassName =
        'flex min-h-9 items-center justify-center rounded px-3 py-2 text-base leading-5 font-semibold';

    if (href === null) {
        return (
            <span
                aria-disabled="true"
                aria-label={label}
                className={cn(
                    baseClassName,
                    'cursor-not-allowed bg-gray-200 text-gray-500 dark:bg-dark-800 dark:text-dark-500 dark:inset-ring dark:inset-ring-dark-600',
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
            onSuccess={onNavigate}
            aria-label={label}
            className={cn(
                baseClassName,
                'cursor-pointer bg-blue-100 text-blue-600 outline-none transition-default hover:bg-blue-700 hover:text-white focus-visible:ring-3 focus-visible:ring-blue-600/50 dark:bg-dark-800 dark:text-dark-50 dark:inset-ring dark:inset-ring-dark-600 dark:hover:bg-dark-blue-600 dark:hover:text-white dark:hover:inset-ring-dark-blue-600',
                className,
            )}
        >
            {children}
        </Link>
    );
}
