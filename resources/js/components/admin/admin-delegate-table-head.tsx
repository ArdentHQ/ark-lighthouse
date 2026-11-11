import { DelegateTableHead } from '@/components/delegates/delegate-table-head';
import { useNetworkTerms } from '@/hooks/use-network-terms';
import { capitalise } from '@/lib/utils';

type AdminDelegateTableHeadProperties = {
    rankHeader?: React.ReactNode;
};

export function AdminDelegateTableHead({
    rankHeader = (
        <th scope="col" className="w-20.5 py-2 pl-6">
            Rank
        </th>
    ),
}: AdminDelegateTableHeadProperties) {
    const terms = useNetworkTerms();

    return (
        <DelegateTableHead>
            {rankHeader}
            <th scope="col" className="py-2 md-lg:w-48.75">
                {capitalise(terms.singular)}
            </th>
            <th scope="col" className="w-29 py-2 md-lg:w-auto">
                Status
            </th>
            <th scope="col" className="w-17 py-2 md-lg:w-auto">
                Claim
            </th>
            <th scope="col" className="w-18 py-2 md-lg:w-auto">
                <span aria-hidden="true" className="md-lg:hidden">
                    Confirm.
                </span>
                <span className="max-md-lg:sr-only">Confirmation</span>
            </th>
            <th scope="col" className="w-26 py-2 md-lg:w-auto">
                Notification
            </th>
            <th scope="col" className="w-20 py-2 pr-6 text-right md-lg:w-24">
                Action
            </th>
        </DelegateTableHead>
    );
}
