import type { ComponentPropsWithoutRef } from 'react';
import { cn } from '@/lib/utils';

type StatListProperties = ComponentPropsWithoutRef<'dl'>;

export function StatList({ className, ...properties }: StatListProperties) {
    return (
        <dl
            className={cn(
                'grid gap-px overflow-hidden rounded-md border border-gray-300 bg-gray-300 sm:rounded-xl dark:border-dark-700 dark:bg-dark-700',
                className,
            )}
            {...properties}
        />
    );
}
