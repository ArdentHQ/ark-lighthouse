import { Head } from '@inertiajs/react';
import { AdoptionEmptyState } from '@/components/admin/adoption-empty-state';
import { HighlightedText } from '@/components/highlighted-text';

export default function AdminOverview() {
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
                <AdoptionEmptyState />
            </div>
        </>
    );
}
