import { cn } from '@/lib/utils';

type DividerProperties = React.ComponentPropsWithoutRef<'span'>;

export function Divider({ className, ...properties }: DividerProperties) {
    return (
        <span
            aria-hidden="true"
            className={cn(
                'h-3 w-px shrink-0 bg-gray-300 dark:bg-dark-700',
                className,
            )}
            {...properties}
        />
    );
}
