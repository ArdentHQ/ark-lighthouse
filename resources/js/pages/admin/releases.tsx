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
                <div className="flex items-end justify-between gap-4">
                    <section className="flex flex-col gap-0.5">
                        <h1 className="text-4xl leading-13 font-semibold">
                            <HighlightedText className="px-3">
                                Releases
                            </HighlightedText>
                        </h1>
                        <p className="text-sm leading-5 font-medium text-gray-700">
                            Publish upgrade notices for Core releases and track
                            which delegates have confirmed.
                        </p>
                    </section>
                    <Button
                        className="shrink-0"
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
