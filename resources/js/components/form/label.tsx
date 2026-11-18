import type { ComponentPropsWithoutRef } from 'react';
import { cn } from '@/lib/utils';

type LabelProperties = ComponentPropsWithoutRef<'label'> & {
    disabled?: boolean;
};

export function Label({
    className,
    disabled = false,
    ...properties
}: LabelProperties) {
    return (
        <label
            className={cn(
                'text-sm leading-5 font-medium',
                disabled
                    ? 'text-gray-500 dark:text-dark-500'
                    : 'text-gray-700 dark:text-dark-200',
                className,
            )}
            {...properties}
        />
    );
}
