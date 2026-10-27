import { Head } from '@inertiajs/react';
import { useState } from 'react';
import AddIcon from '@/../images/icons/add.svg?react';
import { CreateReleasePanel } from '@/components/admin/create-release-panel';
import { ReleaseStats } from '@/components/admin/release-stats';
import { HighlightedText } from '@/components/highlighted-text';
import { Button } from '@/components/ui/button';
import type {
    MilestoneActivation,
    ReleaseStats as ReleaseStatsData,
} from '@/types';

type AdminReleasesProperties = {
    stats: ReleaseStatsData;
    verifiedDelegateCount: number;
    availableMilestones: MilestoneActivation[];
};

export default function AdminReleases({
    stats,
    verifiedDelegateCount,
    availableMilestones,
}: AdminReleasesProperties) {
    const [isCreatePanelOpen, setIsCreatePanelOpen] = useState(false);

    return (
        <>
            <Head title="Releases" />
            <div className="flex flex-col gap-6">
                <div className="flex flex-col gap-3 sm:flex-row sm:items-end sm:justify-between sm:gap-4">
                    <section className="flex flex-col gap-0.5">
                        <h1 className="text-2xl leading-9 font-semibold md:text-4xl md:leading-13">
                            <HighlightedText className="px-2.5 md:px-3">
                                Releases
                            </HighlightedText>
                        </h1>
                        <p className="text-sm leading-5 font-medium text-gray-700 sm:max-w-97 md:max-w-120 md-lg:max-w-none">
                            Publish upgrade notices for Core releases and track
                            which delegates have confirmed.
                        </p>
                    </section>
                    <Button
                        className="w-full shrink-0 sm:w-auto"
                        onClick={() => setIsCreatePanelOpen(true)}
                    >
                        <span className="flex size-4 items-center justify-center">
                            <AddIcon />
                        </span>
                        New Release
                    </Button>
                </div>
                <ReleaseStats stats={stats} />
            </div>
            {/* Remounting when the next milestone changes re-selects the new
                nearest milestone after one is claimed by a published release. */}
            <CreateReleasePanel
                key={availableMilestones[0]?.height ?? 'none'}
                open={isCreatePanelOpen}
                onOpenChange={setIsCreatePanelOpen}
                verifiedDelegateCount={verifiedDelegateCount}
                availableMilestones={availableMilestones}
            />
        </>
    );
}
