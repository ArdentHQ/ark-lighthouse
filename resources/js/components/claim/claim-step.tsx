import type { ReactNode } from 'react';
import { useEffect, useId, useRef } from 'react';
import { HighlightedText } from '@/components/highlighted-text';
import { cn } from '@/lib/utils';

type ClaimStepProperties = {
    number: number;
    title: string;
    description?: string;
    /** Scroll to and fade in the step when the user just advanced to it. */
    isRevealed?: boolean;
    children: ReactNode;
};

/**
 * Expanded panel for the claim step the user is currently on.
 */
export function ClaimStep({
    number,
    title,
    description,
    isRevealed = false,
    children,
}: ClaimStepProperties) {
    const headingId = useId();
    const sectionRef = useRef<HTMLElement>(null);
    const headingRef = useRef<HTMLHeadingElement>(null);

    useEffect(() => {
        if (!isRevealed) {
            return;
        }

        const prefersReducedMotion = window.matchMedia(
            '(prefers-reduced-motion: reduce)',
        ).matches;

        sectionRef.current?.scrollIntoView({
            behavior: prefersReducedMotion ? 'auto' : 'smooth',
            block: 'start',
        });
        headingRef.current?.focus({ preventScroll: true });
    }, [isRevealed]);

    return (
        <section
            ref={sectionRef}
            aria-labelledby={headingId}
            className={cn(
                'flex scroll-mt-4 flex-col items-center gap-4 border-t border-gray-300 bg-white px-6 pt-4 pb-6 max-md:-mx-6 md:rounded-xl md:border md:px-2 md:pb-2 md-lg:px-6 md-lg:pb-6 dark:border-dark-700 dark:bg-dark-900',
                isRevealed &&
                    'motion-safe:animate-in motion-safe:duration-500 motion-safe:fade-in-0',
            )}
        >
            <div className="flex w-full flex-col gap-1 md:px-4 md-lg:max-w-180 md-lg:px-0">
                <h2
                    ref={headingRef}
                    id={headingId}
                    tabIndex={-1}
                    className="flex flex-wrap items-center gap-x-2 text-base leading-6 font-semibold text-gray-900 outline-none md:text-xl md:leading-8 dark:gap-x-1.5 dark:text-dark-50"
                >
                    <HighlightedText
                        compact
                        className="px-2 dark:px-0 dark:text-dark-200 dark:[&>[aria-hidden]]:hidden"
                    >
                        Step {number}
                        <span className="hidden dark:inline">.</span>
                    </HighlightedText>
                    {title}
                </h2>
                {description && (
                    <p className="text-sm leading-5 text-gray-700 dark:text-dark-200">
                        {description}
                    </p>
                )}
            </div>

            <div className="w-full md-lg:max-w-188">{children}</div>
        </section>
    );
}
