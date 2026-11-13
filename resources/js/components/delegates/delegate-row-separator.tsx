import { cn } from '@/lib/utils';

type DelegateRowSeparatorProperties = React.ComponentPropsWithoutRef<'span'>;

export function DelegateRowSeparator({
    className,
    ...properties
}: DelegateRowSeparatorProperties) {
    return (
        <span
            aria-hidden="true"
            className={cn(
                'h-px bg-[repeating-linear-gradient(to_right,var(--color-gray-300)_0_2px,transparent_2px_4px)] dark:bg-[repeating-linear-gradient(to_right,var(--color-dark-700)_0_2px,transparent_2px_4px)]',
                className,
            )}
            {...properties}
        />
    );
}
