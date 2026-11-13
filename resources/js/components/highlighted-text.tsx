import { cn } from '@/lib/utils';

type HighlightedTextProperties = React.ComponentPropsWithoutRef<'span'> & {
    markerClassName?: string;
    /** Smaller markers for headings around 20px, which the default ones overwhelm. */
    compact?: boolean;
    muted?: boolean;
};

export function HighlightedText({
    className,
    markerClassName,
    compact = false,
    muted = false,
    children,
    ...properties
}: HighlightedTextProperties) {
    const markerColor = muted ? 'bg-gray-500' : 'bg-blue-600';

    return (
        <span
            className={cn(
                'relative isolate inline-block [--highlight-height:0.73em]',
                muted ? 'text-gray-500' : 'text-blue-800',
                'dark:text-dark-50',
                className,
            )}
            {...properties}
        >
            <span
                aria-hidden="true"
                className={cn(
                    'absolute inset-x-0.75 top-[0.4375em] -z-10 h-(--highlight-height) dark:hidden',
                    muted ? 'bg-gray-200' : 'bg-blue-100',
                    !compact && 'md:inset-x-1',
                    markerClassName,
                )}
            />
            <span
                aria-hidden="true"
                className={cn(
                    'absolute top-[0.4375em] left-0.5 h-(--highlight-height) w-0.5 rounded-full dark:hidden',
                    markerColor,
                    !compact && 'md:left-0.75',
                )}
            >
                <span
                    className={cn(
                        'absolute -bottom-0.75 left-1/2 size-1.5 -translate-x-1/2 rounded-full',
                        markerColor,
                        !compact && 'md:-bottom-1 md:size-2',
                    )}
                />
            </span>
            <span
                aria-hidden="true"
                className={cn(
                    'absolute top-[0.4375em] right-0.5 h-(--highlight-height) w-0.5 rounded-full dark:hidden',
                    markerColor,
                    !compact && 'md:right-0.75',
                )}
            >
                <span
                    className={cn(
                        'absolute -top-0.75 left-1/2 size-1.5 -translate-x-1/2 rounded-full',
                        markerColor,
                        !compact && 'md:-top-1 md:size-2 lg:-top-1.25',
                    )}
                />
            </span>
            {children}
        </span>
    );
}
