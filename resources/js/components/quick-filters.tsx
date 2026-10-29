import CheckIcon from '@/../images/icons/check.svg?react';
import {
    DropdownMenu,
    DropdownMenuCheckboxItem,
    DropdownMenuContent,
    DropdownMenuSeparator,
    DropdownMenuTrigger,
} from '@/components/ui/dropdown-menu';
import { cn } from '@/lib/utils';

type QuickFiltersProperties<Filter extends string> = {
    options: Filter[];
    labels: Record<Filter, string>;
    selected: Filter[];
    onChange: (filters: Filter[]) => void;
    isDisabled?: boolean;
};

type QuickFilterChipProperties = {
    label: string;
    isChecked: boolean;
    isDisabled: boolean;
    onToggle: () => void;
};

type QuickFilterCheckboxProperties = {
    isChecked: boolean;
    isDisabled?: boolean;
};

const menuItemClassName =
    'cursor-pointer gap-2 rounded-lg px-3 py-2 text-sm leading-5 font-medium text-gray-700 focus:bg-gray-100 focus:text-gray-700 data-[state=checked]:bg-blue-100 data-[state=checked]:font-semibold data-[state=checked]:text-blue-600 [&>span:first-child]:hidden';

export function QuickFilters<Filter extends string>({
    options,
    labels,
    selected: filters,
    onChange,
    isDisabled = false,
}: QuickFiltersProperties<Filter>) {
    const handleToggle = (filter: Filter) => {
        onChange(
            filters.includes(filter)
                ? filters.filter((current) => current !== filter)
                : [...filters, filter],
        );
    };

    const handleClear = () => {
        onChange([]);
    };

    return (
        <>
            <fieldset
                disabled={isDisabled}
                className="flex items-center gap-2 max-md:hidden"
            >
                <legend className="float-left mr-0 text-base leading-6 font-semibold whitespace-nowrap text-gray-700">
                    Quick filters:
                </legend>
                {options.map((filter) => (
                    <QuickFilterChip
                        key={filter}
                        label={labels[filter]}
                        isChecked={filters.includes(filter)}
                        isDisabled={isDisabled}
                        onToggle={() => handleToggle(filter)}
                    />
                ))}
            </fieldset>

            <DropdownMenu modal={false}>
                <DropdownMenuTrigger
                    disabled={isDisabled}
                    className="shrink-0 cursor-pointer rounded bg-blue-100 px-3 py-2 text-base leading-5 font-semibold whitespace-nowrap text-blue-600 outline-none transition-default hover:bg-blue-200 focus-visible:ring-3 focus-visible:ring-blue-600/50 disabled:cursor-not-allowed disabled:bg-gray-100 disabled:text-gray-500 md:hidden"
                >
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
                    {options.map((filter) => (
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
    label,
    isChecked,
    isDisabled,
    onToggle,
}: QuickFilterChipProperties) {
    return (
        <label
            className={cn(
                'flex h-9 items-center gap-3 rounded border py-2 pr-3 pl-2 text-sm leading-5 font-semibold whitespace-nowrap transition-default has-focus-visible:ring-3 has-focus-visible:ring-blue-600/50',
                isDisabled
                    ? 'cursor-not-allowed border-blue-gray-300 bg-gray-100 text-gray-500'
                    : isChecked
                      ? 'cursor-pointer border-blue-200 bg-gray-200 text-blue-600'
                      : 'cursor-pointer border-blue-gray-300 bg-white text-blue-gray-700 hover:bg-gray-100',
            )}
        >
            <input
                type="checkbox"
                checked={isChecked}
                onChange={onToggle}
                className="sr-only"
            />
            <QuickFilterCheckbox
                isChecked={isChecked}
                isDisabled={isDisabled}
            />
            {label}
        </label>
    );
}

function QuickFilterCheckbox({
    isChecked,
    isDisabled = false,
}: QuickFilterCheckboxProperties) {
    return (
        <span
            aria-hidden="true"
            className={cn(
                'flex size-5 shrink-0 items-center justify-center rounded border-2',
                isChecked
                    ? 'border-blue-600 bg-blue-600 text-white'
                    : isDisabled
                      ? 'border-gray-300 bg-gray-200'
                      : 'border-gray-300 bg-white',
            )}
        >
            {isChecked && <CheckIcon />}
        </span>
    );
}
