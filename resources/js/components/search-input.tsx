import DeleteIcon from '@/../images/icons/delete.svg?react';
import type { ListSearchState } from '@/hooks/use-list-search';
import { useIsMobile } from '@/hooks/use-mobile';
import { cn } from '@/lib/utils';

type SearchInputProperties = {
    id: string;
    label: string;
    searchState: ListSearchState;
    placeholder: string;
    /** Shown instead of the placeholder on screens narrower than 640px. */
    compactPlaceholder?: string;
    className?: string;
    inputClassName?: string;
};

export function SearchInput({
    id,
    label,
    searchState,
    placeholder,
    compactPlaceholder,
    className,
    inputClassName,
}: SearchInputProperties) {
    const { value, inputReference, handleChange, handleClear } = searchState;
    const isCompact = useIsMobile(640);

    return (
        <div
            className={cn(
                'flex items-center gap-2 rounded border bg-white px-4 transition-default focus-within:border-blue-600 focus-within:ring-3 focus-within:ring-blue-200 not-focus-within:hover:border-blue-400 not-focus-within:hover:ring-3 not-focus-within:hover:ring-gray-200 dark:border-dark-500 dark:bg-dark-900 dark:focus-within:border-dark-blue-500 dark:focus-within:ring-dark-blue-700 dark:not-focus-within:hover:border-dark-blue-600 dark:not-focus-within:hover:ring-dark-blue-800',
                className,
            )}
        >
            <label htmlFor={id} className="sr-only">
                {label}
            </label>
            <input
                ref={inputReference}
                id={id}
                type="search"
                value={value}
                onChange={handleChange}
                placeholder={
                    isCompact && compactPlaceholder !== undefined
                        ? compactPlaceholder
                        : placeholder
                }
                autoComplete="off"
                spellCheck={false}
                className={cn(
                    'min-w-0 flex-1 bg-transparent text-ellipsis text-gray-900 outline-none placeholder:text-gray-500 dark:text-dark-50 dark:placeholder:text-dark-500 [&::-webkit-search-cancel-button]:hidden',
                    inputClassName,
                )}
            />
            {value !== '' && (
                <button
                    type="button"
                    onClick={handleClear}
                    aria-label="Clear search"
                    className="flex shrink-0 cursor-pointer items-center rounded p-1 text-sm leading-5 font-semibold whitespace-nowrap text-blue-600 outline-none transition-default hover:bg-blue-200 hover:text-blue-700 focus-visible:ring-3 focus-visible:ring-blue-600/50 sm:px-2 sm:py-0.5 dark:text-dark-blue-400 dark:hover:bg-dark-blue-800 dark:hover:text-dark-blue-300"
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
