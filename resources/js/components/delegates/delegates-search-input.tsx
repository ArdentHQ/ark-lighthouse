import DeleteIcon from '@/../images/icons/delete.svg?react';
import type { DelegatesSearchState } from '@/hooks/use-delegates-search';
import { cn } from '@/lib/utils';

type DelegatesSearchInputProperties = {
    id: string;
    searchState: DelegatesSearchState;
    placeholder: string;
    className?: string;
    inputClassName?: string;
};

export function DelegatesSearchInput({
    id,
    searchState,
    placeholder,
    className,
    inputClassName,
}: DelegatesSearchInputProperties) {
    const { value, inputReference, handleChange, handleClear } = searchState;

    return (
        <div
            className={cn(
                'flex items-center gap-2 rounded border bg-white px-4 transition-default focus-within:border-blue-600 focus-within:ring-3 focus-within:ring-blue-200',
                className,
            )}
        >
            <label htmlFor={id} className="sr-only">
                Search delegates by name, address, or public key
            </label>
            <input
                ref={inputReference}
                id={id}
                type="search"
                value={value}
                onChange={handleChange}
                placeholder={placeholder}
                autoComplete="off"
                spellCheck={false}
                className={cn(
                    'min-w-0 flex-1 bg-transparent text-ellipsis text-gray-900 outline-none placeholder:text-gray-500 [&::-webkit-search-cancel-button]:hidden',
                    inputClassName,
                )}
            />
            {value !== '' && (
                <button
                    type="button"
                    onClick={handleClear}
                    aria-label="Clear search"
                    className="flex shrink-0 cursor-pointer items-center rounded p-1 text-sm leading-5 font-semibold whitespace-nowrap text-blue-600 outline-none transition-default hover:bg-blue-200 hover:text-blue-700 focus-visible:ring-3 focus-visible:ring-blue-600/50 sm:px-2 sm:py-0.5"
                >
                    <span aria-hidden="true" className="max-sm:hidden">
                        Clear search
                    </span>
                    <DeleteIcon aria-hidden="true" className="sm:hidden" />
                </button>
            )}
        </div>
    );
}
