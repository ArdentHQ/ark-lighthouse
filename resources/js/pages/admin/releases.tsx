import { Head } from '@inertiajs/react';
import { ReleaseStats } from '@/components/admin/release-stats';
import { HighlightedText } from '@/components/highlighted-text';
import type { ReleaseStats as ReleaseStatsData } from '@/types';

type AdminReleasesProperties = {
    stats: ReleaseStatsData;
};

export default function AdminReleases({ stats }: AdminReleasesProperties) {
    return (
        <>
            <Head title="Releases" />
            <div className="flex flex-col gap-6">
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
                <ReleaseStats stats={stats} />
            </div>
        </>
    );
}
