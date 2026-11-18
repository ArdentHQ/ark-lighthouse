import { Head, setLayoutProps } from '@inertiajs/react';
import { useState } from 'react';
import { EarlierReleasesBlock } from '@/components/dashboard/earlier-releases-block';
import { LatestFromBlog } from '@/components/dashboard/latest-from-blog';
import { MilestonesBlock } from '@/components/dashboard/milestones-block';
import { MyDelegatesTable } from '@/components/dashboard/my-delegates-table';
import { NodeGuides } from '@/components/dashboard/node-guides';
import { ReleaseTimelineTabs } from '@/components/dashboard/release-timeline-tabs';
import { UpgradeBlock } from '@/components/dashboard/upgrade-block';
import { useNetworkTerms } from '@/hooks/use-network-terms';
import type {
    ClaimedDelegate,
    DashboardEarlierRelease,
    DashboardMilestone,
    DashboardNews,
    PendingUpgrade,
} from '@/types';

type DashboardProperties = {
    upgrade: PendingUpgrade | null;
    delegates: ClaimedDelegate[];
    latestVersion: string | null;
    milestones: DashboardMilestone[];
    earlierReleases: DashboardEarlierRelease[];
    news: DashboardNews;
};

export default function Dashboard({
    upgrade,
    delegates,
    latestVersion,
    milestones,
    earlierReleases,
    news,
}: DashboardProperties) {
    const terms = useNetworkTerms();
    const [isEditingConfirmations, setIsEditingConfirmations] = useState(false);
    setLayoutProps({ topSpacing: 'medium' });

    const isUpgradeHidden =
        upgrade !== null &&
        upgrade.delegates.length <= 1 &&
        upgrade.delegates.every((delegate) => delegate.isUpdated);
    const isUpgradeVisible =
        upgrade !== null && (!isUpgradeHidden || isEditingConfirmations);

    return (
        <>
            <Head title="Dashboard" />

            <div className="flex flex-col gap-6 md:gap-3">
                <section className="flex flex-col gap-0.5">
                    <h1 className="text-2xl leading-9 font-semibold text-gray-900 md:text-4xl md:leading-13 dark:text-dark-50">
                        Dashboard
                    </h1>
                    <p className="text-sm leading-5 font-medium text-gray-700 dark:text-dark-200">
                        Track releases, {terms.singular} updates, and upcoming
                        milestones.
                    </p>
                </section>

                {isUpgradeVisible && (
                    <div className="-mx-6 md:mx-0">
                        <UpgradeBlock
                            release={upgrade.release}
                            activation={upgrade.activation}
                            delegates={upgrade.delegates}
                            releaseId={upgrade.release.id}
                            isEditingConfirmations={isEditingConfirmations}
                            onFinishEditing={() =>
                                setIsEditingConfirmations(false)
                            }
                        />
                    </div>
                )}

                <div className="flex flex-col gap-6 md:gap-3 lg:flex-row lg:items-start">
                    <div className="-mx-6 flex min-w-0 flex-1 flex-col gap-6 sm:mx-0 md:gap-3">
                        {delegates.length > 0 && (
                            <MyDelegatesTable
                                delegates={delegates}
                                latestVersion={latestVersion}
                                onEditConfirmations={
                                    isUpgradeHidden && !isEditingConfirmations
                                        ? () => setIsEditingConfirmations(true)
                                        : undefined
                                }
                            />
                        )}
                        <ReleaseTimelineTabs
                            milestones={
                                <MilestonesBlock milestones={milestones} />
                            }
                            earlierReleases={
                                <EarlierReleasesBlock
                                    releases={earlierReleases}
                                />
                            }
                        />
                    </div>

                    <aside
                        aria-label="News and guides"
                        className="grid gap-3 md-lg:grid-cols-2 md-lg:items-start lg:ml-auto lg:w-87 lg:shrink-0 lg:grid-cols-1"
                    >
                        <LatestFromBlog blog={news.blog} />
                        <NodeGuides guides={news.guides} />
                    </aside>
                </div>
            </div>
        </>
    );
}
