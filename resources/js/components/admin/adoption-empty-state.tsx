import noPublishedReleaseIllustration from '@/../images/no-published-release.svg';
import { Button } from '@/components/ui/button';

export function AdoptionEmptyState() {
    return (
        <section className="flex flex-col items-center gap-4 rounded-xl border border-gray-300 bg-white px-6 py-12">
            <div className="flex flex-col items-center gap-2">
                <img src={noPublishedReleaseIllustration} alt="" />
                <div className="flex flex-col items-center gap-0.5 text-center text-sm leading-5">
                    <h2 className="font-semibold text-gray-900">
                        No published release yet
                    </h2>
                    <p className="text-gray-700">
                        Publish a release to start tracking delegate
                        confirmations and on-chain adoption.
                    </p>
                </div>
            </div>
            <Button
                disabled
                className="h-auto rounded bg-blue-600 px-3 py-2 leading-5 font-semibold text-white shadow-none disabled:pointer-events-auto disabled:cursor-not-allowed"
            >
                Go to Releases
            </Button>
        </section>
    );
}
