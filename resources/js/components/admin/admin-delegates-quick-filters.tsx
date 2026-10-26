import { router } from '@inertiajs/react';
import CheckIcon from '@/../images/icons/check.svg?react';
import {
    DropdownMenu,
    DropdownMenuCheckboxItem,
    DropdownMenuContent,
    DropdownMenuSeparator,
    DropdownMenuTrigger,
} from '@/components/ui/dropdown-menu';
import { cn } from '@/lib/utils';
import { delegates as adminDelegates } from '@/routes/admin';
import type { DelegateFilter, DelegatesQuery } from '@/types';

type AdminDelegatesQuickFiltersProperties = {
    filters: DelegateFilter[];
    query: DelegatesQuery;
};

type QuickFilterChipProperties = {
    filter: DelegateFilter;
    isChecked: boolean;
    onToggle: (filter: DelegateFilter) => void;
};

type QuickFilterCheckboxProperties = {
    isChecked: boolean;
};

const quickFilters: DelegateFilter[] = [
    'standby',
    'not_confirmed',
    'unclaimed',
];

const labels: Record<DelegateFilter, string> = {
    standby: 'Standby',
    not_confirmed: 'Not confirmed',
    unclaimed: 'Unclaimed',
};

const menuItemClassName =
    'cursor-pointer gap-2 rounded-lg px-3 py-2 text-sm leading-5 font-medium text-gray-700 focus:bg-gray-100 focus:text-gray-700 data-[state=checked]:bg-blue-100 data-[state=checked]:font-semibold data-[state=checked]:text-blue-600 [&>span:first-child]:hidden';

export function AdminDelegatesQuickFilters({
    filters,
    query,
}: AdminDelegatesQuickFiltersProperties) {
    const visit = (nextFilters: DelegateFilter[]) => {
        router.get(
            adminDelegates.url({
                query: {
                    ...query,
                    filters: nextFilters.length > 0 ? nextFilters : undefined,
                },
            }),
            {},
            { preserveState: true, preserveScroll: true },
        );
    };

    const handleToggle = (filter: DelegateFilter) => {
        visit(
            filters.includes(filter)
                ? filters.filter((current) => current !== filter)
                : [...filters, filter],
        );
    };

    const handleClear = () => {
        visit([]);
    };

    return (
        <>
            <fieldset className="flex items-center gap-2 max-md:hidden">
                <legend className="float-left mr-0 text-base leading-6 font-semibold whitespace-nowrap text-gray-700">
                    Quick filters:
                </legend>
                {quickFilters.map((filter) => (
                    <QuickFilterChip
                        key={filter}
                        filter={filter}
                        isChecked={filters.includes(filter)}
                        onToggle={handleToggle}
                    />
                ))}
            </fieldset>

            <DropdownMenu modal={false}>
                <DropdownMenuTrigger className="shrink-0 cursor-pointer rounded bg-blue-100 px-3 py-2 text-base leading-5 font-semibold whitespace-nowrap text-blue-600 outline-none transition-default hover:bg-blue-200 focus-visible:ring-3 focus-visible:ring-blue-600/50 md:hidden">
                    Quick filters
                    {filters.length > 0 && ` (${filters.length})`}
                </DropdownMenuTrigger>
                <DropdownMenuContent
                    align="start"
                    className="flex min-w-42.5 flex-col rounded-lg border-gray-300 bg-white p-1 shadow-[0px_5px_1px_rgba(92,102,114,0.01),0px_3px_1px_rgba(92,102,114,0.05),0px_1px_0.5px_rgba(92,102,114,0.09),0px_0px_0.5px_rgba(92,102,114,0.1)]"
                >
                    <DropdownMenuCheckboxItem
                        checked={filters.length === 0}
                        onCheckedChange={handleClear}
                        onSelect={(event) => event.preventDefault()}
                        className={menuItemClassName}
                    >
                        <QuickFilterCheckbox isChecked={filters.length === 0} />
                        All
                    </DropdownMenuCheckboxItem>
                    <DropdownMenuSeparator className="-mx-1 my-1 bg-gray-300" />
                    {quickFilters.map((filter) => (
                        <DropdownMenuCheckboxItem
                            key={filter}
                            checked={filters.includes(filter)}
                            onCheckedChange={() => handleToggle(filter)}
                            onSelect={(event) => event.preventDefault()}
                            className={menuItemClassName}
                        >
                            <QuickFilterCheckbox
                                isChecked={filters.includes(filter)}
                            />
                            {labels[filter]}
                        </DropdownMenuCheckboxItem>
                    ))}
                </DropdownMenuContent>
            </DropdownMenu>
        </>
    );
}

function QuickFilterChip({
    filter,
    isChecked,
    onToggle,
}: QuickFilterChipProperties) {
    return (
        <label
            className={cn(
                'flex h-9 cursor-pointer items-center gap-3 rounded border py-2 pr-3 pl-2 text-sm leading-5 font-semibold whitespace-nowrap transition-default has-focus-visible:ring-3 has-focus-visible:ring-blue-600/50',
                isChecked
                    ? 'border-blue-200 bg-gray-200 text-blue-600'
                    : 'border-blue-gray-300 bg-white text-blue-gray-700 hover:bg-gray-100',
            )}
        >
            <input
                type="checkbox"
                checked={isChecked}
                onChange={() => onToggle(filter)}
                className="sr-only"
            />
            <QuickFilterCheckbox isChecked={isChecked} />
            {labels[filter]}
        </label>
    );
}

function QuickFilterCheckbox({ isChecked }: QuickFilterCheckboxProperties) {
    return (
        <span
            aria-hidden="true"
            className={cn(
                'flex size-5 shrink-0 items-center justify-center rounded border-2',
                isChecked
                    ? 'border-blue-600 bg-blue-600 text-white'
                    : 'border-gray-300 bg-white',
            )}
        >
            {isChecked && <CheckIcon />}
        </span>
    );
}
