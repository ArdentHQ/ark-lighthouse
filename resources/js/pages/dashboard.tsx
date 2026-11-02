import { Head, setLayoutProps } from '@inertiajs/react';
import { MyDelegatesTable } from '@/components/dashboard/my-delegates-table';
import { UpgradeBlock } from '@/components/dashboard/upgrade-block';
import { HighlightedText } from '@/components/highlighted-text';
import type { ClaimedDelegate, PendingUpgrade } from '@/types';

type DashboardProperties = {
    upgrade: PendingUpgrade | null;
    delegates: ClaimedDelegate[];
    latestVersion: string | null;
};

export default function Dashboard({
    upgrade,
    delegates,
    latestVersion,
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

                {delegates.length > 0 && (
                    <div className="-mx-6 sm:mx-0">
                        <MyDelegatesTable
                            delegates={delegates}
                            latestVersion={latestVersion}
                        />
                    </div>
                )}
            </div>
        </>
    );
}
