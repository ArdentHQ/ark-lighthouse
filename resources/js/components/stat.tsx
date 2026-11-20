import type { ReactNode } from 'react';
import { cn } from '@/lib/utils';

type StatProperties = {
    label: ReactNode;
    value: ReactNode;
    footer: ReactNode;
    expandsFrom?: 'sm' | 'md';
    footerClassName?: string;
};

const expandedLabelClasses = {
    sm: 'sm:px-6 sm:text-sm sm:leading-5 sm:font-semibold',
    md: 'md:px-6 md:text-sm md:leading-5 md:font-semibold',
};

const expandedValueClasses = {
    sm: 'sm:px-6',
    md: 'md:px-6',
};

export function Stat({
    label,
    value,
    footer,
    expandsFrom = 'sm',
    footerClassName,
}: StatProperties) {
    return (
        <div className="flex flex-col bg-white dark:bg-dark-900">
            <dt
                className={cn(
                    'px-4 pt-3 text-xs leading-4 font-medium text-gray-700 dark:text-dark-200',
                    expandedLabelClasses[expandsFrom],
                )}
            >
                {label}
            </dt>
            <dd
                className={cn(
                    'flex-1 px-4 pt-1 pb-2 text-lg leading-7.5 font-semibold whitespace-nowrap text-gray-900 md:text-2xl md:leading-9 dark:text-dark-50',
                    expandedValueClasses[expandsFrom],
                )}
            >
                {value}
            </dd>
            <dd
                className={cn(
                    'bg-gray-100 px-4 py-1.5 text-xs leading-4 font-medium text-gray-700 dark:bg-dark-950 dark:text-dark-200',
                    expandedLabelClasses[expandsFrom],
                    footerClassName,
                )}
            >
                {footer}
            </dd>
        </div>
    );
}
