import { cn } from '@/lib/utils';

type DelegateConfirmationBadgeProperties = {
    className?: string;
};

export function DelegateConfirmationBadge({
    className,
}: DelegateConfirmationBadgeProperties) {
    return (
        <span
            className={cn(
                'inline-flex w-25.75 justify-center rounded border border-gray-300 px-2 py-0.5 text-xs leading-4 font-semibold whitespace-nowrap text-gray-500 dark:border-dark-700 dark:text-dark-500',
                className,
            )}
        >
            Pending
        </span>
    );
}
