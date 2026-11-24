import { setLayoutProps } from '@inertiajs/react';
import { ActiveSetConfirmed } from '@/components/admin/active-set-confirmed';
import { AdoptionEmptyState } from '@/components/admin/adoption-empty-state';
import { ConfirmationsSincePublication } from '@/components/admin/confirmations-since-publication';
import { DelegatesAwaitingConfirmation } from '@/components/admin/delegates-awaiting-confirmation';
import { NetworkStats } from '@/components/admin/network-stats';
import { ObservedOnChain } from '@/components/admin/observed-on-chain';
import { PageHead } from '@/components/page-head';
import { useNetworkTerms } from '@/hooks/use-network-terms';
import type {
    ActiveSetConfirmations,
    AwaitingConfirmation,
    ConfirmationHistory,
    NetworkStats as NetworkStatsData,
    ObservedVersions,
} from '@/types';

type UnpublishedOverviewProperties = {
    activeSet: null;
    awaitingConfirmation: null;
    observed: null;
    networkStats: null;
    targetVersion: null;
    confirmationHistory: null;
};

/**
 * The adoption data of a published release is deferred, so it is undefined
 * while it loads.
 */
type PublishedOverviewProperties = {
    activeSet?: ActiveSetConfirmations;
    awaitingConfirmation?: AwaitingConfirmation;
    observed?: ObservedVersions;
    networkStats?: NetworkStatsData;
    targetVersion: string;
    confirmationHistory?: ConfirmationHistory;
};

type AdminOverviewProperties =
    UnpublishedOverviewProperties | PublishedOverviewProperties;

export default function AdminOverview(properties: AdminOverviewProperties) {
    setLayoutProps({ topSpacing: 'medium' });
    const terms = useNetworkTerms();

    return (
        <>
            <PageHead
                title="Overview - Admin"
                description={`Follow ${terms.software} release adoption and ${terms.singular} update confirmations across the network.`}
                noIndex
            />
            <div className="flex flex-col gap-6">
                <section className="flex flex-col gap-0.5">
                    <h1 className="text-2xl leading-9 font-semibold text-gray-900 md:text-4xl md:leading-13 dark:text-dark-50">
                        Adoption Overview
                    </h1>
                    <p className="text-sm leading-5 font-medium text-gray-700 dark:text-dark-200">
                        Track {terms.singular} update adoption and outreach
                        progress.
                    </p>
                </section>
                {properties.targetVersion !== null ? (
                    <AdoptionOverview {...properties} />
                ) : (
                    <AdoptionEmptyState />
                )}
            </div>
        </>
    );
}

function AdoptionOverview({
    activeSet,
    awaitingConfirmation,
    observed,
    networkStats,
    targetVersion,
    confirmationHistory,
}: PublishedOverviewProperties) {
    return (
        <div className="flex flex-col gap-4 md:gap-6">
            <div className="flex flex-col gap-4 sm:gap-3 sm:rounded-xl sm:border sm:border-gray-300 sm:bg-white sm:p-2 dark:sm:border-dark-700 dark:sm:bg-dark-900">
                <div className="grid gap-2 lg:grid-cols-[minmax(0,1fr)_21rem]">
                    <ActiveSetConfirmed confirmations={activeSet} />
                    <ObservedOnChain
                        version={targetVersion}
                        counts={observed}
                    />
                </div>
                <hr className="-mx-6 border-gray-300 sm:hidden dark:border-dark-700" />
                <DelegatesAwaitingConfirmation
                    awaitingConfirmation={awaitingConfirmation}
                    targetVersion={targetVersion}
                />
            </div>
            <hr className="-mx-6 border-gray-300 sm:hidden dark:border-dark-700" />
            <NetworkStats stats={networkStats} />
            <ConfirmationsSincePublication
                version={targetVersion}
                history={confirmationHistory}
                activeTotal={activeSet?.activeTotal}
                majorityThreshold={activeSet?.majorityThreshold}
            />
        </div>
    );
}
