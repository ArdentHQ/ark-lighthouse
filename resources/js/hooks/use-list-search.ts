import { router } from '@inertiajs/react';
import { useEffect, useRef, useState } from 'react';
import type { ListQuery, ListRoute } from '@/types';

type UseListSearchOptions = {
    route: ListRoute;
    query: ListQuery;
    search: string;
};

export type ListSearchState = {
    value: string;
    inputReference: React.RefObject<HTMLInputElement | null>;
    handleChange: (event: React.ChangeEvent<HTMLInputElement>) => void;
    handleSubmit: (event: React.FormEvent<HTMLFormElement>) => void;
    handleClear: () => void;
};

const SEARCH_DEBOUNCE_MILLISECONDS = 300;

export function useListSearch({
    route,
    query,
    search,
}: UseListSearchOptions): ListSearchState {
    const [value, setValue] = useState(search);
    const inputReference = useRef<HTMLInputElement>(null);
    const debounceTimeout = useRef<ReturnType<typeof setTimeout>>(undefined);

    useEffect(() => () => clearTimeout(debounceTimeout.current), []);

    const visit = (term: string) => {
        clearTimeout(debounceTimeout.current);

        router.get(
            route.url({
                query: { ...query, search: term.trim() || undefined },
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

    return { value, inputReference, handleChange, handleSubmit, handleClear };
}
