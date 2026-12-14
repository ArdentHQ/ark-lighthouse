import { ClaimDelegateSteps } from '@/components/home/claim-delegate-steps';
import { DelegatesTable } from '@/components/home/delegates-table';
import { HomeHero } from '@/components/home/home-hero';
import { PageHead } from '@/components/page-head';
import { useNetworkTerms } from '@/hooks/use-network-terms';
import { capitalise } from '@/lib/utils';
import type { Delegate, PaginatedResource, SortDirection } from '@/types';

type WelcomeProperties = {
    delegates: PaginatedResource<Delegate>;
    perPageOptions: number[];
    defaultPerPage: number;
    direction: SortDirection;
    search: string;
};

export default function Welcome({
    delegates,
    perPageOptions,
    defaultPerPage,
    direction,
    search,
}: WelcomeProperties) {
    const terms = useNetworkTerms();

    return (
        <>
            <PageHead
                title={`Find Your ${capitalise(terms.singular)}`}
                description={`Claim your ${terms.singular} to receive ${terms.software} release notices, milestone activation reminders and missed block alerts, and let the core team know once you have updated.`}
            />
            <div className="flex flex-col gap-6 md:gap-8">
                <HomeHero />
                <div className="flex flex-col gap-4">
                    <ClaimDelegateSteps />
                    <DelegatesTable
                        delegates={delegates}
                        perPageOptions={perPageOptions}
                        defaultPerPage={defaultPerPage}
                        direction={direction}
                        search={search}
                    />
                </div>
            </div>
        </>
    );
}
