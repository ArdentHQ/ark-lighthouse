import { cn } from '@/lib/utils';

type DelegateCardFieldProperties = React.ComponentPropsWithoutRef<'div'> & {
    label: string;
    labelClassName?: string;
};

export function DelegateCardField({
    label,
    labelClassName,
    className,
    children,
    ...properties
}: DelegateCardFieldProperties) {
    return (
        <div className={cn('flex flex-col gap-1', className)} {...properties}>
            <dt
                className={cn(
                    'text-xs leading-4 font-semibold text-gray-700',
                    labelClassName,
                )}
            >
                {label}
            </dt>
            <dd className="flex gap-2">{children}</dd>
        </div>
    );
}
