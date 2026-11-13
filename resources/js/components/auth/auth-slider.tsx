import { useEffect, useState } from 'react';
import slideIllustrationCompactDark from '@/../images/login/slide-illustration-compact-dark.svg';
import slideIllustrationCompact from '@/../images/login/slide-illustration-compact.svg';
import slideIllustrationDark from '@/../images/login/slide-illustration-dark.svg';
import slideIllustration from '@/../images/login/slide-illustration.svg';
import { HighlightedText } from '@/components/highlighted-text';
import { useNetworkTerms } from '@/hooks/use-network-terms';
import { cn } from '@/lib/utils';
import type { NetworkTerms } from '@/types';

type SlideLine = {
    text: string;
    isHighlighted?: boolean;
};

type Slide = {
    lines: SlideLine[];
    description: string;
    image: string;
    darkImage: string;
    compactImage: string;
    compactDarkImage: string;
};

function buildSlides(terms: NetworkTerms): Slide[] {
    return [
        {
            lines: [
                { text: 'Never miss', isHighlighted: true },
                { text: 'a mandatory update' },
            ],
            description: `We email every ${terms.singular} the moment a consensus-critical release ships, so an upgrade never depends on someone reading the right channel.`,
            image: slideIllustration,
            darkImage: slideIllustrationDark,
            compactImage: slideIllustrationCompact,
            compactDarkImage: slideIllustrationCompactDark,
        },
        {
            lines: [
                { text: 'See milestones', isHighlighted: true },
                { text: 'before they land' },
            ],
            description:
                "Activation heights turned into real dates, estimated from the network's recent block times and recalculated as it speeds up or slows down.",
            image: slideIllustration,
            darkImage: slideIllustrationDark,
            compactImage: slideIllustrationCompact,
            compactDarkImage: slideIllustrationCompactDark,
        },
        {
            lines: [
                { text: 'Confirm once', isHighlighted: true },
                { text: 'for every node you run' },
            ],
            description: `Claim each of your ${terms.plural} and mark them updated individually. The network is checked against what you tell us, so nothing rests on a single click.`,
            image: slideIllustration,
            darkImage: slideIllustrationDark,
            compactImage: slideIllustrationCompact,
            compactDarkImage: slideIllustrationCompactDark,
        },
        {
            lines: [
                { text: 'Know an upgrade request' },
                { text: 'is really ours', isHighlighted: true },
            ],
            description:
                "Every release we publish appears on your dashboard. If an urgent message tells you to patch and it isn't here, it didn't come from us.",
            image: slideIllustration,
            darkImage: slideIllustrationDark,
            compactImage: slideIllustrationCompact,
            compactDarkImage: slideIllustrationCompactDark,
        },
    ];
}

const AUTOPLAY_INTERVAL_MS = 6000;

export function AuthSlider() {
    const terms = useNetworkTerms();
    const slides = buildSlides(terms);
    const [activeIndex, setActiveIndex] = useState(0);
    const [isPaused, setIsPaused] = useState(false);

    useEffect(() => {
        if (isPaused) {
            return;
        }

        const timeout = window.setTimeout(() => {
            setActiveIndex((index) => (index + 1) % slides.length);
        }, AUTOPLAY_INTERVAL_MS);

        return () => window.clearTimeout(timeout);
    }, [activeIndex, isPaused, slides.length]);

    return (
        <section
            aria-roledescription="carousel"
            aria-label="ARK Lighthouse highlights"
            onMouseEnter={() => setIsPaused(true)}
            onMouseLeave={() => setIsPaused(false)}
            onFocus={() => setIsPaused(true)}
            onBlur={() => setIsPaused(false)}
            className="relative h-60 w-full overflow-hidden rounded-lg border border-blue-200 bg-[linear-gradient(-12deg,var(--color-blue-50)_51.65%,#c2dbf2_101.2%)] lg:h-137.5 lg:bg-[linear-gradient(-39.44deg,var(--color-blue-50)_51.65%,#c2dbf2_101.2%)] xl:bg-[linear-gradient(-31.47deg,var(--color-blue-50)_51.65%,#c2dbf2_101.2%)] dark:border-dark-blue-800 dark:bg-[linear-gradient(-12deg,var(--color-dark-blue-700)_51.65%,var(--color-dark-blue-800)_101.2%)] dark:lg:bg-[linear-gradient(-39.44deg,var(--color-dark-blue-700)_51.65%,var(--color-dark-blue-800)_101.2%)] dark:xl:bg-[linear-gradient(-31.47deg,var(--color-dark-blue-700)_51.65%,var(--color-dark-blue-800)_101.2%)]"
        >
            {slides.map((slide, index) => (
                <LoginSlide
                    key={slide.lines[0].text}
                    slide={slide}
                    position={index + 1}
                    total={slides.length}
                    isActive={index === activeIndex}
                />
            ))}

            <div className="absolute bottom-6 left-6 flex gap-2 lg:left-5 xl:left-12">
                {slides.map((slide, index) => (
                    <button
                        key={slide.lines[0].text}
                        type="button"
                        onClick={() => setActiveIndex(index)}
                        aria-label={`Show slide ${index + 1} of ${slides.length}`}
                        aria-current={
                            index === activeIndex ? 'true' : undefined
                        }
                        className={cn(
                            'size-3 cursor-pointer rounded-full border-2 outline-none transition-default focus-visible:ring-3 focus-visible:ring-blue-600/50',
                            index === activeIndex
                                ? 'border-blue-500 bg-blue-500'
                                : 'border-blue-200 hover:border-blue-400',
                        )}
                    />
                ))}
            </div>
        </section>
    );
}

type LoginSlideProperties = {
    slide: Slide;
    position: number;
    total: number;
    isActive: boolean;
};

function LoginSlide({
    slide,
    position,
    total,
    isActive,
}: LoginSlideProperties) {
    return (
        <div
            role="group"
            aria-roledescription="slide"
            aria-label={`${position} of ${total}`}
            aria-hidden={!isActive}
            inert={!isActive}
            className={cn(
                'absolute inset-0 transition-opacity duration-500 ease-in-out motion-reduce:transition-none',
                isActive ? 'opacity-100' : 'opacity-0',
            )}
        >
            <img
                src={slide.compactImage}
                alt=""
                width={226.766}
                height={237.774}
                className="absolute top-1 right-0 max-w-none lg:hidden dark:hidden"
            />
            <img
                src={slide.compactDarkImage}
                alt=""
                width={228}
                height={238}
                className="absolute top-1 right-0 hidden max-w-none dark:block dark:lg:hidden"
            />
            <img
                src={slide.image}
                alt=""
                width={313}
                height={535.715}
                className="absolute top-4 right-[-1.5px] hidden max-w-none lg:block dark:lg:hidden"
            />
            <img
                src={slide.darkImage}
                alt=""
                width={313}
                height={535.715}
                className="absolute top-4 right-[-1.5px] hidden max-w-none dark:lg:block"
            />

            <div className="absolute top-6 left-6 flex flex-col gap-0.5 lg:top-1/2 lg:left-5 lg:-translate-y-1/2 xl:top-31 xl:left-12 xl:translate-y-0">
                <h2 className="flex flex-col items-start font-bold">
                    {slide.lines.map((line) =>
                        line.isHighlighted ? (
                            <HighlightedText
                                key={line.text}
                                markerClassName="bg-blue-300"
                                className="pr-3 pl-2 text-4xl leading-13 [--highlight-height:0.6875em] xl:pl-2.5 xl:text-5xl xl:leading-17 dark:px-0 dark:text-dark-blue-50 dark:xl:pl-0 dark:[&>[aria-hidden]]:hidden"
                            >
                                {line.text}
                            </HighlightedText>
                        ) : (
                            <span
                                key={line.text}
                                className="text-[32px] leading-11.5 text-blue-900 xl:text-4xl xl:leading-13 dark:text-dark-blue-200"
                            >
                                {line.text}
                            </span>
                        ),
                    )}
                </h2>
                <p className="w-120 text-sm leading-5 font-medium text-gray-700 md-lg:w-150 lg:w-80 xl:w-110 xl:text-base xl:leading-6 xl:font-normal dark:text-dark-blue-200">
                    {slide.description}
                </p>
            </div>
        </div>
    );
}
