import { Head } from '@inertiajs/react';
import { HighlightedText } from '@/components/highlighted-text';
import { UserDelegatesTable } from '@/components/user/user-delegates-table';
import type {
    DelegateClaim,
    DelegateFilter,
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
    filters: DelegateFilter[];
    claim: DelegateClaim | null;
};

export default function Delegates(tableProperties: DelegatesProperties) {
    return (
        <>
            <Head title="Delegates" />
            <div className="flex flex-col gap-6">
                <section className="flex flex-col gap-0.5">
                    <h1 className="text-4xl leading-13 font-semibold">
                        <HighlightedText className="px-3">
                            Claim
                        </HighlightedText>{' '}
                        Delegate
                    </h1>
                    <p className="text-sm leading-5 font-medium text-gray-700">
                        Find the delegate you operate and verify ownership to
                        link it to your account.
                    </p>
                </section>
                <UserDelegatesTable {...tableProperties} />
            </div>
        </>
    );
}
