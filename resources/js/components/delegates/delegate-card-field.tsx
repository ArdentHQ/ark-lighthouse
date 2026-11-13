import { cn } from '@/lib/utils';

type DelegateCardFieldProperties = React.ComponentPropsWithoutRef<'div'> & {
    label: string;
    labelClassName?: string;
    valueClassName?: string;
};

export function DelegateCardField({
    label,
    labelClassName,
    valueClassName,
    className,
    children,
    ...properties
}: DelegateCardFieldProperties) {
    return (
        <div className={cn('flex flex-col gap-1', className)} {...properties}>
            <dt
                className={cn(
                    'text-xs leading-4 font-semibold text-gray-700 dark:text-dark-200',
                    labelClassName,
                )}
            >
                {label}
            </dt>
            <dd className={cn('flex gap-2', valueClassName)}>{children}</dd>
        </div>
    );
}
