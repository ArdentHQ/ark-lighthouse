import { useState } from 'react';
import AddIcon from '@/../images/icons/add.svg?react';
import { AdminReleasesList } from '@/components/admin/admin-releases-list';
import { ReleasePanel } from '@/components/admin/release-panel';
import { ReleaseStats } from '@/components/admin/release-stats';
import { PageHead } from '@/components/page-head';
import { Button } from '@/components/ui/button';
import { useNetworkTerms } from '@/hooks/use-network-terms';
import type {
    AdminRelease,
    MilestoneActivation,
    PaginatedResource,
    ReleaseFilter,
    ReleaseStats as ReleaseStatsData,
    ReleaseStatus,
    ReleaseStatusCounts,
} from '@/types';

type AdminReleasesProperties = {
    stats: ReleaseStatsData;
    releases: PaginatedResource<AdminRelease>;
    statusCounts: ReleaseStatusCounts;
    perPageOptions: number[];
    search: string;
    status: ReleaseStatus | null;
    filters: ReleaseFilter[];
    verifiedDelegateCount: number;
    availableMilestones: MilestoneActivation[];
};

export default function AdminReleases({
    stats,
    verifiedDelegateCount,
    availableMilestones,
    ...listProperties
}: AdminReleasesProperties) {
    const terms = useNetworkTerms();
    const [isCreatePanelOpen, setIsCreatePanelOpen] = useState(false);
    const [savedCount, setSavedCount] = useState(0);
    const [editedRelease, setEditedRelease] = useState<AdminRelease>();
    const [isEditPanelOpen, setIsEditPanelOpen] = useState(false);
    const [editCount, setEditCount] = useState(0);

    function handleEditRelease(release: AdminRelease): void {
        setEditedRelease(release);
        setEditCount((count) => count + 1);
        setIsEditPanelOpen(true);
    }

    return (
        <>
            <PageHead
                title="Releases - Admin"
                description={`Draft, publish and manage ${terms.software} releases and their milestones.`}
                noIndex
            />
            <div className="flex flex-col gap-6">
                <div className="flex flex-col gap-3 sm:flex-row sm:items-end sm:justify-between sm:gap-4">
                    <section className="flex flex-col gap-0.5">
                        <h1 className="text-2xl leading-9 font-semibold text-gray-900 md:text-4xl md:leading-13 dark:text-dark-50">
                            Releases
                        </h1>
                        <p className="text-sm leading-5 font-medium text-gray-700 sm:max-w-97 md:max-w-120 md-lg:max-w-none dark:text-dark-200">
                            Publish upgrade notices for {terms.software}{' '}
                            releases and track which {terms.plural} have
                            confirmed.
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
                <AdminReleasesList
                    {...listProperties}
                    onEditRelease={handleEditRelease}
                />
            </div>
            <ReleasePanel
                key={savedCount}
                open={isCreatePanelOpen}
                onOpenChange={setIsCreatePanelOpen}
                onSaved={() => setSavedCount((count) => count + 1)}
                verifiedDelegateCount={verifiedDelegateCount}
                availableMilestones={availableMilestones}
            />
            {editedRelease !== undefined && (
                <ReleasePanel
                    key={editCount}
                    open={isEditPanelOpen}
                    onOpenChange={setIsEditPanelOpen}
                    verifiedDelegateCount={verifiedDelegateCount}
                    availableMilestones={availableMilestones}
                    release={editedRelease}
                />
            )}
        </>
    );
}
