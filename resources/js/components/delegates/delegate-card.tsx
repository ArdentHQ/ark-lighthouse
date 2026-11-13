import { cn } from '@/lib/utils';

type DelegateCardProperties = Omit<
    React.ComponentPropsWithoutRef<'li'>,
    'title'
> & {
    title: React.ReactNode;
    action: React.ReactNode;
    headerClassName?: string;
};

export function DelegateCard({
    title,
    action,
    headerClassName,
    className,
    children,
    ...properties
}: DelegateCardProperties) {
    return (
        <li
            className={cn(
                'overflow-hidden rounded border border-gray-300 dark:border-dark-700',
                className,
            )}
            {...properties}
        >
            <div
                className={cn(
                    'flex items-center justify-between gap-2 bg-gray-100 px-4 py-2 text-sm leading-5 font-semibold dark:bg-dark-950',
                    headerClassName,
                )}
            >
                {title}
                {action}
            </div>
            {children}
        </li>
    );
}
