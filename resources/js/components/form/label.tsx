import type { ComponentPropsWithoutRef } from 'react';
import { cn } from '@/lib/utils';

type LabelProperties = ComponentPropsWithoutRef<'label'>;

export function Label({ className, ...properties }: LabelProperties) {
    return (
        <label
            className={cn(
                'text-sm leading-5 font-medium text-gray-700 dark:text-dark-200',
                className,
            )}
            {...properties}
        />
    );
}
