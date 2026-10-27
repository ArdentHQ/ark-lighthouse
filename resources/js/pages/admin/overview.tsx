import { Head } from '@inertiajs/react';
import { ActiveSetConfirmed } from '@/components/admin/active-set-confirmed';
import { AdoptionEmptyState } from '@/components/admin/adoption-empty-state';
import { DelegatesAwaitingConfirmation } from '@/components/admin/delegates-awaiting-confirmation';
import { ObservedOnChain } from '@/components/admin/observed-on-chain';
import { HighlightedText } from '@/components/highlighted-text';
import type {
    ActiveSet,
    ActiveSetConfirmations,
    AwaitingConfirmation,
    ObservedVersions,
} from '@/types';

// TODO: Remove these hardcoded counts once release confirmations and observed versions are stored.
const CONFIRMED_COUNT = 41;
const OBSERVED_COUNTS = {
    observed: 34,
    confirmedNotObserved: 9,
    observedNotConfirmed: 2,
    versionUnavailable: 6,
};

type AdminOverviewProperties = {
    latestVersion: string | null;
    activeSet: ActiveSet | null;
    awaitingConfirmation: AwaitingConfirmation | null;
};

function confirmationsOf(activeSet: ActiveSet): ActiveSetConfirmations {
    return {
        ...activeSet,
        confirmed: CONFIRMED_COUNT,
        aboveMajority: Math.max(
            0,
            CONFIRMED_COUNT - activeSet.majorityThreshold,
        ),
        notConfirmed: Math.max(0, activeSet.activeTotal - CONFIRMED_COUNT),
    };
}

function observedVersionsOf(version: string): ObservedVersions {
    return { version, ...OBSERVED_COUNTS };
}

export default function AdminOverview({
    latestVersion,
    activeSet,
    awaitingConfirmation,
}: AdminOverviewProperties) {
    const hasPublishedRelease =
        latestVersion !== null &&
        activeSet !== null &&
        awaitingConfirmation !== null;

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
                {hasPublishedRelease ? (
                    <div className="flex flex-col gap-4 sm:gap-3 sm:rounded-xl sm:border sm:border-gray-300 sm:bg-white sm:p-2">
                        <div className="grid gap-2 lg:grid-cols-[minmax(0,1fr)_21rem]">
                            <ActiveSetConfirmed
                                confirmations={confirmationsOf(activeSet)}
                            />
                            <ObservedOnChain
                                observed={observedVersionsOf(latestVersion)}
                            />
                        </div>
                        <hr className="-mx-6 border-gray-300 sm:hidden" />
                        <DelegatesAwaitingConfirmation
                            awaitingConfirmation={awaitingConfirmation}
                        />
                    </div>
                ) : (
                    <AdoptionEmptyState />
                )}
            </div>
        </>
    );
}
