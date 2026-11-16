import { Head } from '@inertiajs/react';
import { HighlightedText } from '@/components/highlighted-text';
import { UserDelegatesTable } from '@/components/user/user-delegates-table';
import { useNetworkTerms } from '@/hooks/use-network-terms';
import { capitalise } from '@/lib/utils';
import type {
    DelegateClaim,
    DelegateStatus,
    DelegateStatusCounts,
    PaginatedResource,
    SortDirection,
    UserDelegate,
} from '@/types';

type DelegatesProperties = {
    statusCounts: DelegateStatusCounts;
    delegates: PaginatedResource<UserDelegate>;
    perPageOptions: number[];
    direction: SortDirection;
    search: string;
    status: DelegateStatus | null;
    claim: DelegateClaim | null;
};

export default function Delegates(tableProperties: DelegatesProperties) {
    const terms = useNetworkTerms();

    return (
        <>
            <Head title={capitalise(terms.plural)} />
            <div className="flex flex-col gap-6">
                <section className="flex flex-col gap-0.5">
                    <h1 className="text-2xl leading-9 font-semibold md:text-4xl md:leading-13">
                        <HighlightedText className="px-3 dark:px-0">
                            Claim
                        </HighlightedText>{' '}
                        {capitalise(terms.singular)}
                    </h1>
                    <p className="text-sm leading-5 font-medium text-gray-700 dark:text-dark-200">
                        Find the {terms.singular} you operate and verify
                        ownership to link it to your account.
                    </p>
                </section>
                <UserDelegatesTable {...tableProperties} />
            </div>
        </>
    );
}
