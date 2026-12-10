import { PageHead } from '@/components/page-head';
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
    defaultPerPage: number;
    direction: SortDirection;
    search: string;
    status: DelegateStatus | null;
    claim: DelegateClaim | null;
};

export default function Delegates(tableProperties: DelegatesProperties) {
    const terms = useNetworkTerms();

    return (
        <>
            <PageHead
                title={`Claim ${capitalise(terms.singular)}`}
                description={`Find the ${terms.singular} you operate and verify ownership to link it to your account.`}
                noIndex
            />
            <div className="flex flex-col gap-6">
                <section className="flex flex-col gap-0.5">
                    <h1 className="text-2xl leading-9 font-semibold text-gray-900 md:text-4xl md:leading-13 dark:text-dark-50">
                        Claim {capitalise(terms.singular)}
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
