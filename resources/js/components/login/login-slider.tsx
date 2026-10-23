import { useEffect, useState } from 'react';
import slideIllustrationCompact from '@/../images/login/slide-illustration-compact.svg';
import slideIllustration from '@/../images/login/slide-illustration.svg';
import { cn } from '@/lib/utils';

type SlideLine = {
    text: string;
    isHighlighted?: boolean;
};

type Slide = {
    lines: SlideLine[];
    description: string;
    image: string;
    compactImage: string;
};

const SLIDES: Slide[] = [
    {
        lines: [
            { text: 'Never miss', isHighlighted: true },
            { text: 'a mandatory update' },
        ],
        description:
            'We email every delegate the moment a consensus-critical release ships, so an upgrade never depends on someone reading the right channel.',
        image: slideIllustration,
        compactImage: slideIllustrationCompact,
    },
    {
        lines: [
            { text: 'See milestones', isHighlighted: true },
            { text: 'before they land' },
        ],
        description:
            "Activation heights turned into real dates, estimated from the network's recent block times and recalculated as it speeds up or slows down.",
        image: slideIllustration,
        compactImage: slideIllustrationCompact,
    },
    {
        lines: [
            { text: 'Confirm once', isHighlighted: true },
            { text: 'for every node you run' },
        ],
        description:
            'Claim each of your delegates and mark them updated individually. The network is checked against what you tell us, so nothing rests on a single click.',
        image: slideIllustration,
        compactImage: slideIllustrationCompact,
    },
    {
        lines: [
            { text: 'Know an upgrade request' },
            { text: 'is really ours', isHighlighted: true },
        ],
        description:
            "Every release we publish appears on your dashboard. If an urgent message tells you to patch and it isn't here, it didn't come from us.",
        image: slideIllustration,
        compactImage: slideIllustrationCompact,
    },
];

const AUTOPLAY_INTERVAL_MS = 6000;

export function LoginSlider() {
    const [activeIndex, setActiveIndex] = useState(0);
    const [isPaused, setIsPaused] = useState(false);

    useEffect(() => {
        if (isPaused) {
            return;
        }

        const timeout = window.setTimeout(() => {
            setActiveIndex((index) => (index + 1) % SLIDES.length);
        }, AUTOPLAY_INTERVAL_MS);

        return () => window.clearTimeout(timeout);
    }, [activeIndex, isPaused]);

    return (
        <section
            aria-roledescription="carousel"
            aria-label="ARK Lighthouse highlights"
            onMouseEnter={() => setIsPaused(true)}
            onMouseLeave={() => setIsPaused(false)}
            onFocus={() => setIsPaused(true)}
            onBlur={() => setIsPaused(false)}
            className="relative h-60 w-full overflow-hidden rounded-lg border border-blue-200 bg-[linear-gradient(-12deg,var(--color-blue-50)_51.65%,#c2dbf2_101.2%)] lg:h-137.5 lg:bg-[linear-gradient(-39.44deg,var(--color-blue-50)_51.65%,#c2dbf2_101.2%)] xl:bg-[linear-gradient(-31.47deg,var(--color-blue-50)_51.65%,#c2dbf2_101.2%)]"
        >
            {SLIDES.map((slide, index) => (
                <LoginSlide
                    key={slide.lines[0].text}
                    slide={slide}
                    position={index + 1}
                    isActive={index === activeIndex}
                />
            ))}

            <div className="absolute bottom-5.5 left-5.5 flex gap-2 lg:left-4.5 xl:bottom-5.75 xl:left-11.75">
                {SLIDES.map((slide, index) => (
                    <button
                        key={slide.lines[0].text}
                        type="button"
                        onClick={() => setActiveIndex(index)}
                        aria-label={`Show slide ${index + 1} of ${SLIDES.length}`}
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
    isActive: boolean;
};

function LoginSlide({ slide, position, isActive }: LoginSlideProperties) {
    return (
        <div
            role="group"
            aria-roledescription="slide"
            aria-label={`${position} of ${SLIDES.length}`}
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
                className="absolute top-0.5 right-0 max-w-none lg:hidden"
            />
            <img
                src={slide.image}
                alt=""
                width={313}
                height={535.715}
                className="absolute top-3.25 right-[-1.5px] hidden max-w-none lg:block"
            />

            <div className="absolute top-5.75 left-5.75 flex flex-col gap-0.5 lg:top-1/2 lg:left-4.5 lg:-translate-y-1/2 xl:top-30.75 xl:left-11.75 xl:translate-y-0">
                <h2 className="flex flex-col items-start font-bold">
                    {slide.lines.map((line) =>
                        line.isHighlighted ? (
                            <HighlightedLine key={line.text} text={line.text} />
                        ) : (
                            <span
                                key={line.text}
                                className="text-[32px] leading-11.5 text-blue-900 xl:text-4xl xl:leading-13"
                            >
                                {line.text}
                            </span>
                        ),
                    )}
                </h2>
                <p className="w-120 text-sm leading-5 font-medium text-gray-700 md-lg:w-150 lg:w-80 xl:w-110 xl:text-base xl:leading-6 xl:font-normal">
                    {slide.description}
                </p>
            </div>
        </div>
    );
}

function HighlightedLine({ text }: { text: string }) {
    return (
        <span className="relative isolate inline-block pr-3 pl-2 text-4xl leading-13 text-blue-800 xl:pl-2.5 xl:text-5xl xl:leading-17">
            <span
                aria-hidden="true"
                className="absolute top-4.25 right-1 left-1 -z-10 h-6.25 bg-blue-300 xl:top-5.25 xl:h-8.25"
            />
            <span
                aria-hidden="true"
                className="absolute top-4.25 left-0.75 h-6.25 w-0.5 rounded-full bg-blue-600 xl:top-5.25 xl:h-8.25"
            >
                <span className="absolute -bottom-1.25 left-1/2 size-2 -translate-x-1/2 rounded-full bg-blue-600" />
            </span>
            <span
                aria-hidden="true"
                className="absolute top-3.75 right-0.75 h-6.75 w-0.5 rounded-full bg-blue-600 xl:top-4.75 xl:h-8.75"
            >
                <span className="absolute -top-1.25 left-1/2 size-2 -translate-x-1/2 rounded-full bg-blue-600 xl:-top-0.75" />
            </span>
            {text}
        </span>
    );
}
