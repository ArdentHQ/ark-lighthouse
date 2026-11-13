import { cn } from '@/lib/utils';

type DelegateActionButtonProperties = React.ComponentPropsWithoutRef<'button'>;

export const delegateActionClassName =
    'cursor-pointer rounded px-2 py-0.5 text-sm leading-5 font-semibold text-blue-600 outline-none transition-default focus-visible:ring-3 focus-visible:ring-blue-600/50 not-disabled:hover:bg-blue-200 not-disabled:hover:text-blue-700 disabled:cursor-not-allowed disabled:opacity-50 dark:text-dark-blue-400 dark:not-disabled:hover:bg-dark-blue-800 dark:not-disabled:hover:text-dark-blue-300';

export function DelegateActionButton({
    className,
    type = 'button',
    ...properties
}: DelegateActionButtonProperties) {
    return (
        <button
            type={type}
            className={cn(delegateActionClassName, className)}
            {...properties}
        />
    );
}
