import lighthouseDark from '@/../images/lighthouse-dark.svg';
import { HighlightedText } from '@/components/highlighted-text';
import { useNetworkTerms } from '@/hooks/use-network-terms';
import { capitalise } from '@/lib/utils';

export function HomeHero() {
    const terms = useNetworkTerms();

    return (
        <section className="flex flex-col gap-2 sm:gap-0">
            <h1 className="flex flex-wrap gap-x-2 text-[32px] leading-11.5 font-bold text-gray-900 md:gap-x-4 md:text-5xl md:leading-17 lg:text-6xl lg:leading-21 dark:text-dark-50">
                <span>Find Your</span>{' '}
                <span className="inline-flex items-center gap-1">
                    <img
                        src={lighthouseDark}
                        alt=""
                        width={56}
                        height={64}
                        className="hidden h-[1.07em] w-auto dark:block"
                    />
                    <HighlightedText className="pr-2.25 pl-3 md:pr-3.5 lg:pl-3.75 dark:px-0 dark:text-dark-blue-500 dark:[&>[aria-hidden]]:hidden">
                        {capitalise(terms.singular)}
                    </HighlightedText>
                </span>
            </h1>

            <p className="max-w-170 text-sm leading-5 text-gray-700 md:text-lg md:leading-7.5 dark:text-dark-200">
                Claim your {terms.singular} to receive {terms.software} update
                notices, milestone alerts, and other important information for
                node operators.
            </p>
        </section>
    );
}
