import { router } from '@inertiajs/react';
import { useEffect, useRef, useState } from 'react';
import type { DelegatesQuery, DelegatesRoute } from '@/types';

type UseDelegatesSearchOptions = {
    route: DelegatesRoute;
    query: DelegatesQuery;
    search: string;
};

export type DelegatesSearchState = {
    value: string;
    inputReference: React.RefObject<HTMLInputElement | null>;
    handleChange: (event: React.ChangeEvent<HTMLInputElement>) => void;
    handleSubmit: (event: React.FormEvent<HTMLFormElement>) => void;
    handleClear: () => void;
};

const SEARCH_DEBOUNCE_MILLISECONDS = 300;

export function useDelegatesSearch({
    route,
    query,
    search,
}: UseDelegatesSearchOptions): DelegatesSearchState {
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
