import { cn } from '@/lib/utils';

type DelegateTableProperties = React.ComponentPropsWithoutRef<'table'>;

export function DelegateTable({
    className,
    ...properties
}: DelegateTableProperties) {
    return (
        <table
            className={cn(
                'w-full table-fixed border-collapse text-sm leading-5 font-semibold',
                className,
            )}
            {...properties}
        />
    );
}
