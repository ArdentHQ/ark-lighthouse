import { Head, setLayoutProps } from '@inertiajs/react';
import { MyDelegatesTable } from '@/components/dashboard/my-delegates-table';
import { NewsFeed } from '@/components/dashboard/news-feed';
import { NodeGuides } from '@/components/dashboard/node-guides';
import { UpgradeBlock } from '@/components/dashboard/upgrade-block';
import { HighlightedText } from '@/components/highlighted-text';
import type { ClaimedDelegate, DashboardNews, PendingUpgrade } from '@/types';

type DashboardProperties = {
    upgrade: PendingUpgrade | null;
    delegates: ClaimedDelegate[];
    latestVersion: string | null;
    news: DashboardNews;
};

export default function Dashboard({
    upgrade,
    delegates,
    latestVersion,
    news,
}: DashboardProperties) {
    setLayoutProps({ topSpacing: 'medium' });

    return (
        <>
            <Head title="Dashboard" />

            <div className="flex flex-col gap-6 md:gap-3">
                <section className="flex flex-col gap-0.5">
                    <h1 className="text-2xl leading-9 font-semibold md:text-4xl md:leading-13">
                        <HighlightedText className="px-2.5 md:px-3">
                            Dashboard
                        </HighlightedText>
                    </h1>
                    <p className="text-sm leading-5 font-medium text-gray-700">
                        Track releases, delegate updates, and upcoming
                        milestones.
                    </p>
                </section>

                {upgrade !== null && (
                    <div className="-mx-6 md:mx-0">
                        <UpgradeBlock
                            release={upgrade.release}
                            activation={upgrade.activation}
                            delegates={upgrade.delegates}
                            releaseId={upgrade.release.id}
                        />
                    </div>
                )}

                <div className="flex flex-col gap-6 md:gap-3 lg:flex-row lg:items-start">
                    {delegates.length > 0 && (
                        <div className="-mx-6 flex min-w-0 flex-1 flex-col gap-3 sm:mx-0">
                            <MyDelegatesTable
                                delegates={delegates}
                                latestVersion={latestVersion}
                            />
                        </div>
                    )}

                    <aside
                        aria-label="News and guides"
                        className="grid gap-3 md-lg:grid-cols-2 md-lg:items-start lg:ml-auto lg:w-87 lg:shrink-0 lg:grid-cols-1"
                    >
                        <NewsFeed news={news} />
                        <NodeGuides guides={news.guides} />
                    </aside>
                </div>
            </div>
        </>
    );
}
