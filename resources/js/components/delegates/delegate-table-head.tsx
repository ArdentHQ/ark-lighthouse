import { cn } from '@/lib/utils';

type DelegateTableHeadProperties = React.ComponentPropsWithoutRef<'thead'> & {
    rowClassName?: string;
};

export function DelegateTableHead({
    className,
    rowClassName,
    children,
    ...properties
}: DelegateTableHeadProperties) {
    return (
        <thead
            className={cn('bg-gray-100 text-left text-gray-700', className)}
            {...properties}
        >
            <tr className={cn('border-t border-gray-300', rowClassName)}>
                {children}
            </tr>
        </thead>
    );
}
