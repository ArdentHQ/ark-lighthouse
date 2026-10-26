import { cn } from '@/lib/utils';

type HighlightedTextProperties = React.ComponentPropsWithoutRef<'span'> & {
    markerClassName?: string;
};

export function HighlightedText({
    className,
    markerClassName,
    children,
    ...properties
}: HighlightedTextProperties) {
    return (
        <span
            className={cn(
                'relative isolate inline-block text-blue-800 [--highlight-height:0.73em]',
                className,
            )}
            {...properties}
        >
            <span
                aria-hidden="true"
                className={cn(
                    'absolute inset-x-0.75 top-[0.4375em] -z-10 h-(--highlight-height) bg-blue-100 md:inset-x-1',
                    markerClassName,
                )}
            />
            <span
                aria-hidden="true"
                className="absolute top-[0.4375em] left-0.5 h-(--highlight-height) w-0.5 rounded-full bg-blue-600 md:left-0.75"
            >
                <span className="absolute -bottom-0.75 left-1/2 size-1.5 -translate-x-1/2 rounded-full bg-blue-600 md:-bottom-1 md:size-2" />
            </span>
            <span
                aria-hidden="true"
                className="absolute top-[0.4375em] right-0.5 h-(--highlight-height) w-0.5 rounded-full bg-blue-600 md:right-0.75"
            >
                <span className="absolute -top-0.75 left-1/2 size-1.5 -translate-x-1/2 rounded-full bg-blue-600 md:-top-1 md:size-2 lg:-top-1.25" />
            </span>
            {children}
        </span>
    );
}
