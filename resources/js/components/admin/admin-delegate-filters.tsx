import { useRef, useState } from 'react';
import FilterIcon from '@/../images/icons/filter.svg?react';
import { CheckboxIndicator } from '@/components/checkbox-indicator';
import {
    DropdownMenu,
    DropdownMenuCheckboxItem,
    DropdownMenuContent,
    DropdownMenuGroup,
    DropdownMenuLabel,
    DropdownMenuTrigger,
} from '@/components/ui/dropdown-menu';
import { useNetworkTerms } from '@/hooks/use-network-terms';
import { capitalise } from '@/lib/utils';
import type { DelegateFilter } from '@/types';

type AdminDelegateFiltersProperties = {
    selected: DelegateFilter[];
    onChange: (filters: DelegateFilter[]) => void;
};

type FilterGroup = {
    label: string;
    filters: DelegateFilter[];
};

const filterLabels: Record<DelegateFilter, string> = {
    claimed: 'Claimed',
    unclaimed: 'Unclaimed',
    confirmed: 'Confirmed',
    not_confirmed: 'Not confirmed',
    active: 'Active',
    standby: 'Standby',
    resigned: 'Resigned',
};

const MENU_WIDTH = 170;

/**
 * The trigger sits 24px (plus a 1px border) inside the table card, so this
 * offset places the menu 12px clear of the card's right edge.
 */
const BESIDE_TABLE_OFFSET = 37;

const VIEWPORT_MARGIN = 16;

export function AdminDelegateFilters({
    selected,
    onChange,
}: AdminDelegateFiltersProperties) {
    const triggerReference = useRef<HTMLButtonElement>(null);
    const [isBesideTable, setIsBesideTable] = useState(false);
    const terms = useNetworkTerms();

    const filterGroups: FilterGroup[] = [
        { label: 'Claim status', filters: ['claimed', 'unclaimed'] },
        {
            label: 'Confirmation status',
            filters: ['confirmed', 'not_confirmed'],
        },
        {
            label: `${capitalise(terms.singular)} status`,
            filters: ['active', 'standby', 'resigned'],
        },
    ];

    const handleOpenChange = (isOpen: boolean) => {
        const trigger = triggerReference.current;

        if (!isOpen || trigger === null) {
            return;
        }

        const roomBeside =
            window.innerWidth - trigger.getBoundingClientRect().right;

        setIsBesideTable(
            roomBeside >= BESIDE_TABLE_OFFSET + MENU_WIDTH + VIEWPORT_MARGIN,
        );
    };

    const handleToggle = (filter: DelegateFilter) => {
        onChange(
            selected.includes(filter)
                ? selected.filter((current) => current !== filter)
                : [...selected, filter],
        );
    };

    return (
        <DropdownMenu modal={false} onOpenChange={handleOpenChange}>
            <DropdownMenuTrigger
                ref={triggerReference}
                className="flex shrink-0 cursor-pointer items-center justify-center gap-2 rounded bg-blue-100 px-3 py-2 text-sm leading-5 font-semibold whitespace-nowrap text-blue-600 outline-none transition-default hover:bg-blue-200 focus-visible:ring-3 focus-visible:ring-blue-600/50 dark:bg-dark-800 dark:text-dark-200 dark:inset-ring dark:inset-ring-dark-600 dark:hover:bg-dark-blue-600 dark:hover:text-white dark:hover:inset-ring-dark-blue-600"
            >
                <FilterIcon aria-hidden="true" />
                Filter
                {selected.length > 0 && ` (${selected.length})`}
            </DropdownMenuTrigger>
            <DropdownMenuContent
                side={isBesideTable ? 'right' : 'bottom'}
                align={isBesideTable ? 'start' : 'end'}
                sideOffset={isBesideTable ? BESIDE_TABLE_OFFSET : 4}
                collisionPadding={VIEWPORT_MARGIN}
                className="max-h-(--radix-dropdown-menu-content-available-height) min-w-42.5 overflow-y-auto overscroll-contain rounded-lg border-gray-300 bg-white p-0 shadow-[0px_5px_1px_rgba(92,102,114,0.01),0px_3px_1px_rgba(92,102,114,0.05),0px_1px_0.5px_rgba(92,102,114,0.09),0px_0px_0.5px_rgba(92,102,114,0.1)] dark:border-dark-600 dark:bg-dark-900 dark:shadow-[0px_5px_1px_rgba(25,29,34,0.01),0px_3px_1px_rgba(25,29,34,0.05),0px_1px_0.5px_rgba(25,29,34,0.09),0px_0px_0.5px_rgba(25,29,34,0.1)]"
            >
                {filterGroups.map((group) => (
                    <DropdownMenuGroup
                        key={group.label}
                        className="flex flex-col border-t border-gray-300 pt-2 pb-1 first:border-t-0 dark:border-dark-700"
                    >
                        <DropdownMenuLabel className="px-4 pt-0 pb-1 text-xs leading-4 font-medium text-blue-gray-500 dark:text-dark-500">
                            {group.label}
                        </DropdownMenuLabel>
                        {group.filters.map((filter) => (
                            <AdminDelegateFilterItem
                                key={filter}
                                label={filterLabels[filter]}
                                isChecked={selected.includes(filter)}
                                onToggle={() => handleToggle(filter)}
                            />
                        ))}
                    </DropdownMenuGroup>
                ))}
            </DropdownMenuContent>
        </DropdownMenu>
    );
}

type AdminDelegateFilterItemProperties = {
    label: string;
    isChecked: boolean;
    onToggle: () => void;
};

function AdminDelegateFilterItem({
    label,
    isChecked,
    onToggle,
}: AdminDelegateFilterItemProperties) {
    return (
        <DropdownMenuCheckboxItem
            checked={isChecked}
            onCheckedChange={onToggle}
            onSelect={(event) => event.preventDefault()}
            className="group mx-1 my-0.5 cursor-pointer gap-2 rounded-lg px-3 py-2 text-sm leading-5 font-medium text-gray-700 data-[state=checked]:bg-gray-200 data-[state=checked]:font-semibold data-[state=checked]:text-blue-600 data-[state=unchecked]:focus:bg-gray-200 data-[state=unchecked]:focus:font-semibold data-[state=unchecked]:focus:text-gray-900 dark:text-dark-200 dark:data-[state=checked]:bg-dark-950 dark:data-[state=checked]:text-dark-50 dark:data-[state=unchecked]:focus:bg-dark-700 dark:data-[state=unchecked]:focus:text-dark-50 [&>span:first-child]:hidden"
        >
            <CheckboxIndicator
                isChecked={isChecked}
                className="group-focus:border-blue-600 dark:group-focus:border-dark-blue-500"
            />
            {label}
        </DropdownMenuCheckboxItem>
    );
}
