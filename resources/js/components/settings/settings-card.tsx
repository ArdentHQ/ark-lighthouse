import type { ComponentType, ReactNode, SVGProps } from 'react';
import { cn } from '@/lib/utils';

type SettingsCardProperties = {
    title: string;
    icon: ComponentType<SVGProps<SVGSVGElement>>;
    iconClassName?: string;
    className?: string;
    children: ReactNode;
};

export function SettingsCard({
    title,
    icon: Icon,
    iconClassName = 'text-blue-600 dark:text-dark-blue-500 dark:[&_path[fill]]:fill-dark-blue-800',
    className,
    children,
}: SettingsCardProperties) {
    return (
        <section className="bg-white max-sm:-mx-6 max-sm:flex max-sm:flex-col max-sm:gap-3 max-sm:border-t max-sm:border-gray-300 max-sm:px-6 max-sm:py-4 sm:rounded-xl sm:border sm:border-gray-300 dark:border-dark-700 dark:bg-dark-900">
            <h2 className="flex items-center gap-2 border-b border-gray-300 pb-3 text-base leading-6 font-semibold text-gray-900 sm:px-6 sm:pt-3 sm:pb-2 sm:text-lg sm:leading-7.5 dark:border-dark-700 dark:text-dark-50">
                <Icon
                    aria-hidden="true"
                    className={cn('size-4 shrink-0 sm:size-5', iconClassName)}
                />
                {title}
            </h2>
            <div className={className}>{children}</div>
        </section>
    );
}
