import { cn } from '@/lib/utils';

type DelegateNotificationBadgeProperties = {
    isNotified: boolean;
};

export function DelegateNotificationBadge({
    isNotified,
}: DelegateNotificationBadgeProperties) {
    return (
        <span
            className={cn(
                'inline-flex rounded border border-gray-300 bg-white px-2 py-0.5 text-xs leading-4 font-semibold whitespace-nowrap dark:border-dark-700 dark:bg-transparent',
                isNotified
                    ? 'text-gray-700 dark:text-dark-200'
                    : 'text-gray-500 dark:text-dark-500',
            )}
        >
            {isNotified ? 'Email Sent' : 'Not Available'}
        </span>
    );
}
