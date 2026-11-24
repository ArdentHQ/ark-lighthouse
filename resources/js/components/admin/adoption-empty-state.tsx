import { Link } from '@inertiajs/react';
import noPublishedReleaseDarkIllustration from '@/../images/no-published-release-dark.svg';
import noPublishedReleaseIllustration from '@/../images/no-published-release.svg';
import { Button } from '@/components/ui/button';
import { useNetworkTerms } from '@/hooks/use-network-terms';

export function AdoptionEmptyState() {
    const terms = useNetworkTerms();

    return (
        <section className="flex flex-col items-center gap-4 rounded-xl border border-gray-300 bg-white px-6 py-12 dark:border-dark-700 dark:bg-dark-900">
            <div className="flex flex-col items-center gap-2">
                <img
                    src={noPublishedReleaseIllustration}
                    alt=""
                    className="dark:hidden"
                />
                <img
                    src={noPublishedReleaseDarkIllustration}
                    alt=""
                    className="hidden dark:block"
                />
                <div className="flex flex-col items-center gap-0.5 text-center text-sm leading-5">
                    <h2 className="font-semibold text-gray-900 dark:text-dark-50">
                        No published release yet
                    </h2>
                    <p className="text-gray-700 dark:text-dark-200">
                        Publish a release to start tracking {terms.singular}
                        confirmations and on-chain adoption.
                    </p>
                </div>
            </div>
            <Button asChild>
                <Link href="/admin/releases">Go to Releases</Link>
            </Button>
        </section>
    );
}
