import { useLayoutEffect, useRef, useState } from 'react';
import {
    Tooltip,
    TooltipContent,
    TooltipTrigger,
} from '@/components/ui/tooltip';
import { truncateMiddleToWidth } from '@/lib/middle-truncator';
import { cn } from '@/lib/utils';

type MiddleTruncationProperties = Omit<
    React.ComponentPropsWithoutRef<'span'>,
    'children'
> & {
    children: string;
    minimumCharacters?: number;
};

type Measurement = {
    source: string;
    value: string;
};

/**
 * Render text truncated in the middle to whatever width its container gives
 * it, re-measuring on resize. The full text stays available to screen readers
 * and, when truncated, in a tooltip.
 */
export function MiddleTruncation({
    className,
    children,
    minimumCharacters = 0,
    ...properties
}: MiddleTruncationProperties) {
    const containerReference = useRef<HTMLSpanElement>(null);
    const [measurement, setMeasurement] = useState<Measurement | null>(null);

    const displayedText =
        measurement?.source === children ? measurement.value : '';
    const isTruncated = displayedText !== '' && displayedText !== children;

    useLayoutEffect(() => {
        const element = containerReference.current;

        if (element === null) {
            return;
        }

        const recalculate = () => {
            const availableWidth = element.offsetWidth;
            const style = window.getComputedStyle(element);
            const font = `${style.fontStyle} ${style.fontWeight} ${style.fontSize} ${style.fontFamily}`;

            setMeasurement((previous) => {
                // A zero width means the element is not laid out yet. Clearing the text
                // here would hide it for good, since no later resize brings it back.
                if (
                    availableWidth === 0 &&
                    previous?.source === children &&
                    previous.value !== ''
                ) {
                    return previous;
                }

                return {
                    source: children,
                    value: truncateMiddleToWidth(
                        children,
                        availableWidth,
                        font,
                        minimumCharacters,
                    ),
                };
            });
        };

        recalculate();

        const resizeObserver = new ResizeObserver(recalculate);
        resizeObserver.observe(element);

        return () => resizeObserver.disconnect();
    }, [children, minimumCharacters]);

    return (
        <Tooltip open={isTruncated ? undefined : false}>
            <TooltipTrigger asChild>
                <span
                    ref={containerReference}
                    className={cn(
                        'block w-full overflow-hidden text-ellipsis whitespace-nowrap [font-variant-ligatures:none]',
                        className,
                    )}
                    {...properties}
                >
                    <span aria-hidden="true">{displayedText}</span>
                    <span className="sr-only">{children}</span>
                </span>
            </TooltipTrigger>
            <TooltipContent>{children}</TooltipContent>
        </Tooltip>
    );
}
