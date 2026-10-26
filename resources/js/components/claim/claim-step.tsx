import type { ReactNode } from 'react';
import { useId } from 'react';
import { HighlightedText } from '@/components/highlighted-text';

type ClaimStepProperties = {
    number: number;
    title: string;
    description: string;
    children: ReactNode;
};

/**
 * Expanded panel for the claim step the user is currently on.
 */
export function ClaimStep({
    number,
    title,
    description,
    children,
}: ClaimStepProperties) {
    const headingId = useId();

    return (
        <section
            aria-labelledby={headingId}
            className="flex flex-col items-center gap-4 border-t border-gray-300 bg-white px-6 pt-4 pb-6 max-md:-mx-6 md:rounded-xl md:border md:px-2 md:pb-2 md-lg:px-6 md-lg:pb-6"
        >
            <div className="flex w-full flex-col gap-1 md:px-4 md-lg:max-w-180 md-lg:px-0">
                <h2
                    id={headingId}
                    className="flex flex-wrap items-center gap-x-2 text-base leading-6 font-semibold text-gray-900 md:text-xl md:leading-8"
                >
                    <HighlightedText compact className="px-2">
                        Step {number}
                    </HighlightedText>
                    {title}
                </h2>
                <p className="text-sm leading-5 text-gray-700">{description}</p>
            </div>

            <div className="w-full md-lg:max-w-188">{children}</div>
        </section>
    );
}
