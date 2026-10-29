import { Head } from '@inertiajs/react';
import { ActiveSetConfirmed } from '@/components/admin/active-set-confirmed';
import { AdoptionEmptyState } from '@/components/admin/adoption-empty-state';
import { ConfirmationsSincePublication } from '@/components/admin/confirmations-since-publication';
import { DelegatesAwaitingConfirmation } from '@/components/admin/delegates-awaiting-confirmation';
import { NetworkStats } from '@/components/admin/network-stats';
import { ObservedOnChain } from '@/components/admin/observed-on-chain';
import { HighlightedText } from '@/components/highlighted-text';
import type {
    ActiveSetConfirmations,
    AwaitingConfirmation,
    ConfirmationHistory,
    NetworkStats as NetworkStatsData,
    ObservedVersions,
} from '@/types';

// TODO: Remove these hardcoded counts once the versions observed on-chain are stored.
const OBSERVED_COUNTS: Omit<ObservedVersions, 'version'> = {
    observed: 34,
    confirmedNotObserved: 9,
    observedNotConfirmed: 2,
    versionUnavailable: 6,
};

type UnpublishedOverviewProperties = {
    activeSet: null;
    awaitingConfirmation: null;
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
    networkStats?: NetworkStatsData;
    targetVersion: string;
    confirmationHistory?: ConfirmationHistory;
};

type AdminOverviewProperties =
    UnpublishedOverviewProperties | PublishedOverviewProperties;

export default function AdminOverview(properties: AdminOverviewProperties) {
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
    networkStats,
    targetVersion,
    confirmationHistory,
}: PublishedOverviewProperties) {
    return (
        <div className="flex flex-col gap-4 md:gap-6">
            <div className="flex flex-col gap-4 sm:gap-3 sm:rounded-xl sm:border sm:border-gray-300 sm:bg-white sm:p-2">
                <div className="grid gap-2 lg:grid-cols-[minmax(0,1fr)_21rem]">
                    <ActiveSetConfirmed confirmations={activeSet} />
                    <ObservedOnChain
                        version={targetVersion}
                        counts={
                            activeSet === undefined
                                ? undefined
                                : OBSERVED_COUNTS
                        }
                    />
                </div>
                <hr className="-mx-6 border-gray-300 sm:hidden" />
                <DelegatesAwaitingConfirmation
                    awaitingConfirmation={awaitingConfirmation}
                    targetVersion={targetVersion}
                />
            </div>
            <hr className="-mx-6 border-gray-300 sm:hidden" />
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
