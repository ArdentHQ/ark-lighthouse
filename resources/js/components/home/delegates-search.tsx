import { SearchInput } from '@/components/search-input';
import { useListSearch } from '@/hooks/use-list-search';
import { useNetworkTerms } from '@/hooks/use-network-terms';
import { home } from '@/routes';
import type { SortDirection } from '@/types';

type DelegatesSearchProperties = {
    search: string;
    perPage: number;
    direction: SortDirection;
};

export function DelegatesSearch({
    search,
    perPage,
    direction,
}: DelegatesSearchProperties) {
    const terms = useNetworkTerms();
    const searchState = useListSearch({
        route: home,
        query: { per_page: perPage, direction },
        search,
    });

    return (
        <form
            role="search"
            onSubmit={searchState.handleSubmit}
            className="flex flex-col gap-2 rounded bg-blue-100 px-1 pt-1 pb-2 sm:rounded-lg dark:bg-dark-800"
        >
            <SearchInput
                id="delegates-search"
                label={`Search ${terms.plural} by name, address, or public key`}
                searchState={searchState}
                placeholder={`Search by ${terms.singular} name or address...`}
                className="border-blue-200 py-2 sm:h-15"
                inputClassName="text-sm leading-5 sm:text-base sm:leading-6"
            />
            <p className="px-4 text-xs leading-4 font-medium text-gray-700 sm:text-sm sm:leading-5 dark:text-dark-200">
                All registered {terms.plural} are listed, including{' '}
                {terms.plural} that are not currently forging.
            </p>
        </form>
    );
}
