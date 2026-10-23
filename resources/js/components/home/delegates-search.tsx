import { router } from '@inertiajs/react';
import { useEffect, useRef, useState } from 'react';
import DeleteIcon from '@/../images/icons/delete.svg?react';
import type { SortDirection } from '@/types';
import { home } from '@/routes';

type DelegatesSearchProperties = {
    search: string;
    perPage: number;
    direction: SortDirection;
};

const SEARCH_DEBOUNCE_MILLISECONDS = 300;

export function DelegatesSearch({
    search,
    perPage,
    direction,
}: DelegatesSearchProperties) {
    const [value, setValue] = useState(search);
    const inputReference = useRef<HTMLInputElement>(null);
    const debounceTimeout = useRef<ReturnType<typeof setTimeout>>(undefined);

    useEffect(() => () => clearTimeout(debounceTimeout.current), []);

    const visit = (term: string) => {
        clearTimeout(debounceTimeout.current);

        router.get(
            home.url({
                query: {
                    per_page: perPage,
                    direction,
                    search: term.trim() || undefined,
                },
            }),
            {},
            { preserveState: true, preserveScroll: true, replace: true },
        );
    };

    const handleChange = (event: React.ChangeEvent<HTMLInputElement>) => {
        const term = event.target.value;

        setValue(term);
        clearTimeout(debounceTimeout.current);
        debounceTimeout.current = setTimeout(
            () => visit(term),
            SEARCH_DEBOUNCE_MILLISECONDS,
        );
    };

    const handleSubmit = (event: React.FormEvent<HTMLFormElement>) => {
        event.preventDefault();
        visit(value);
    };

    const handleClear = () => {
        setValue('');
        visit('');
        inputReference.current?.focus();
    };

    return (
        <form
            role="search"
            onSubmit={handleSubmit}
            className="flex flex-col gap-2 rounded bg-blue-100 px-1 pt-1 pb-2 sm:rounded-lg"
        >
            <label htmlFor="delegates-search" className="sr-only">
                Search delegates by name, address, or public key
            </label>
            <div className="flex items-center gap-2 rounded border border-blue-200 bg-white px-4 py-2 transition-default focus-within:border-blue-600 focus-within:ring-3 focus-within:ring-blue-200 sm:h-15">
                <input
                    ref={inputReference}
                    id="delegates-search"
                    type="search"
                    value={value}
                    onChange={handleChange}
                    placeholder="Search by delegate name or address..."
                    autoComplete="off"
                    spellCheck={false}
                    className="min-w-0 flex-1 bg-transparent text-sm leading-5 text-ellipsis text-gray-900 outline-none placeholder:text-gray-500 sm:text-base sm:leading-6 [&::-webkit-search-cancel-button]:hidden"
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
            <p className="px-4 text-xs leading-4 font-medium text-gray-700 sm:text-sm sm:leading-5">
                All registered delegates are listed, including delegates that
                are not currently forging.
            </p>
        </form>
    );
}
