import { Head } from '@inertiajs/react';
import { ClaimDelegateSteps } from '@/components/home/claim-delegate-steps';
import { DelegatesTable } from '@/components/home/delegates-table';
import { HomeHero } from '@/components/home/home-hero';
import type { Delegate, PaginatedResource, SortDirection } from '@/types';

type WelcomeProperties = {
    delegates: PaginatedResource<Delegate>;
    perPageOptions: number[];
    direction: SortDirection;
    search: string;
};

export default function Welcome({
    delegates,
    perPageOptions,
    direction,
    search,
}: WelcomeProperties) {
    return (
        <>
            <Head title="Validators" />
            <div className="flex flex-col gap-6 md:gap-8">
                <HomeHero />
                <div className="flex flex-col gap-4">
                    <ClaimDelegateSteps />
                    <DelegatesTable
                        delegates={delegates}
                        perPageOptions={perPageOptions}
                        direction={direction}
                        search={search}
                    />
                </div>
            </div>
        </>
    );
}
