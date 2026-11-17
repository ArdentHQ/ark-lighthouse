import type { ComponentPropsWithoutRef } from 'react';
import { cn } from '@/lib/utils';

type ValueSkeletonProperties = ComponentPropsWithoutRef<'span'>;

export function ValueSkeleton({
    className,
    ...properties
}: ValueSkeletonProperties) {
    return (
        <span
            aria-hidden="true"
            className={cn(
                'inline-block animate-pulse rounded bg-gray-200 align-middle dark:bg-dark-700',
                className,
            )}
            {...properties}
        />
    );
}
