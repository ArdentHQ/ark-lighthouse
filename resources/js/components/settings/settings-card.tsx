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
    iconClassName = 'text-blue-600',
    className,
    children,
}: SettingsCardProperties) {
    return (
        <section className="rounded-xl border border-gray-300 bg-white">
            <h2 className="flex items-center gap-2 border-b border-gray-300 px-6 pt-3 pb-2 text-lg leading-7.5 font-semibold text-gray-900">
                <Icon
                    aria-hidden="true"
                    className={cn('size-5 shrink-0', iconClassName)}
                />
                {title}
            </h2>
            <div className={className}>{children}</div>
        </section>
    );
}
