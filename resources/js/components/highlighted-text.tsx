import { cn } from '@/lib/utils';

type HighlightedTextProperties = React.ComponentPropsWithoutRef<'span'>;

/**
 * Marker-style highlight sized in `em`/`lh` so it scales with the surrounding
 * heading's font size and line height.
 */
export function HighlightedText({
    className,
    children,
    ...properties
}: HighlightedTextProperties) {
    return (
        <span
            className={cn(
                'relative isolate inline-block px-[0.23em] text-blue-800',
                className,
            )}
            {...properties}
        >
            <span
                aria-hidden="true"
                className="absolute inset-x-[0.11em] top-[calc((1lh-1em)/2+0.25em)] -z-10 h-[0.68em] bg-blue-100"
            />
            <span
                aria-hidden="true"
                className="absolute top-[calc((1lh-1em)/2+0.25em)] left-[0.08em] h-[0.68em] w-0.5 rounded-full bg-blue-600"
            >
                <span className="absolute -bottom-[max(3px,0.11em)] left-1/2 size-[max(6px,0.22em)] -translate-x-1/2 rounded-full bg-blue-600" />
            </span>
            <span
                aria-hidden="true"
                className="absolute top-[calc((1lh-1em)/2+0.2em)] right-[0.08em] h-[0.74em] w-0.5 rounded-full bg-blue-600"
            >
                <span className="absolute -top-[max(3px,0.11em)] left-1/2 size-[max(6px,0.22em)] -translate-x-1/2 rounded-full bg-blue-600" />
            </span>
            {children}
        </span>
    );
}
