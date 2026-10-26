import { Head } from '@inertiajs/react';
import { ActiveSetConfirmed } from '@/components/admin/active-set-confirmed';
import { AdoptionEmptyState } from '@/components/admin/adoption-empty-state';
import { ObservedOnChain } from '@/components/admin/observed-on-chain';
import { HighlightedText } from '@/components/highlighted-text';
import type { ActiveSetConfirmations, ObservedVersions } from '@/types';

type AdminOverviewProperties = {
    activeSet: ActiveSetConfirmations;
    observedVersions: ObservedVersions;
};

export default function AdminOverview({
    activeSet,
    observedVersions,
}: AdminOverviewProperties) {
    return (
        <>
            <Head title="Overview" />
            <div className="flex flex-col gap-6">
                <section className="flex flex-col gap-0.5">
                    <h1 className="text-4xl leading-13 font-semibold">
                        <HighlightedText className="px-3">
                            Adoption
                        </HighlightedText>{' '}
                        Overview
                    </h1>
                    <p className="text-sm leading-5 font-medium text-gray-700">
                        Track delegate update adoption and outreach progress.
                    </p>
                </section>
                <div className="grid gap-4 lg:grid-cols-[minmax(0,1fr)_21rem]">
                    <ActiveSetConfirmed confirmations={activeSet} />
                    <ObservedOnChain observed={observedVersions} />
                </div>
                <AdoptionEmptyState />
            </div>
        </>
    );
}
