import InfoIcon from '@/../images/icons/info.svg?react';
import { DelegateTableHead } from '@/components/delegates/delegate-table-head';
import {
    Tooltip,
    TooltipContent,
    TooltipTrigger,
} from '@/components/ui/tooltip';
import { useNetworkTerms } from '@/hooks/use-network-terms';
import { capitalise } from '@/lib/utils';

type DelegateClaimTableHeadProperties = {
    rankHeader: React.ReactNode;
};

export function DelegateClaimTableHead({
    rankHeader,
}: DelegateClaimTableHeadProperties) {
    const terms = useNetworkTerms();

    return (
        <DelegateTableHead rowClassName="border-b">
            {rankHeader}
            <th scope="col" className="py-2 font-semibold lg:w-44">
                {capitalise(terms.singular)}
            </th>
            <th scope="col" className="w-36 py-2 font-semibold lg:w-40 xl:w-47">
                Status
            </th>
            <th
                scope="col"
                className="w-62 py-2 font-semibold max-lg:hidden xl:w-82"
            >
                Address
            </th>
            <th scope="col" className="w-36 py-2 font-semibold lg:w-auto">
                <span className="inline-flex items-center gap-2">
                    Claim
                    <Tooltip>
                        <TooltipTrigger
                            aria-label="About claim status"
                            className="flex cursor-pointer rounded-full outline-none focus-visible:ring-3 focus-visible:ring-blue-600/50"
                        >
                            <InfoIcon
                                aria-hidden="true"
                                className="dark:[&_g>circle]:fill-dark-50 dark:[&_g>path]:stroke-dark-50 dark:[&>path]:fill-dark-700"
                            />
                        </TooltipTrigger>
                        <TooltipContent className="max-w-sm">
                            Claimed {terms.plural} have proven ownership in ARK
                            Lighthouse.
                        </TooltipContent>
                    </Tooltip>
                </span>
            </th>
            <th
                scope="col"
                className="w-24 py-2 pr-6 text-right font-semibold lg:w-30"
            >
                Action
            </th>
        </DelegateTableHead>
    );
}
