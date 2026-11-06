import { NotificationKindIcon } from '@/components/notifications/notification-kind-icon';
import { formatNotificationTime } from '@/lib/dates';
import { cn } from '@/lib/utils';
import type { CenterNotification } from '@/types';

type NotificationItemProperties = {
    notification: CenterNotification;
    now: number;
    /** Shows the whole message with the time beside it, as in the side panel. */
    isExpanded?: boolean;
};

/**
 * A notification with its icon, title, message and when it arrived, with a
 * dot while unread. Collapsed, as in the navbar dropdown, the message is cut
 * to two lines and the time sits below it.
 */
export function NotificationItem({
    notification,
    now,
    isExpanded = false,
}: NotificationItemProperties) {
    const time = (className: string) => (
        <time
            dateTime={notification.created_at}
            className={cn(
                'text-xs leading-4 font-medium whitespace-nowrap text-gray-700',
                className,
            )}
        >
            {formatNotificationTime(notification.created_at, now)}
        </time>
    );

    return (
        <li
            className={cn(
                'flex gap-3 p-3 not-last:border-b not-last:border-gray-300 sm:px-4',
                notification.is_read ? 'bg-white' : 'bg-gray-100',
            )}
        >
            <NotificationKindIcon
                kind={notification.kind}
                className="max-sm:hidden"
            />
            <div className="flex min-w-0 flex-1 flex-col gap-2 sm:gap-0.5">
                <div className="flex flex-col gap-1 sm:gap-0.5">
                    <p className="flex items-center gap-1 text-sm leading-5 font-semibold text-gray-900">
                        <NotificationKindIcon
                            kind={notification.kind}
                            isInline
                            className="sm:hidden"
                        />
                        {notification.title}
                    </p>
                    <p
                        className={cn(
                            'text-xs leading-4 text-gray-700 sm:text-sm sm:leading-5',
                            !isExpanded && 'line-clamp-2',
                        )}
                    >
                        {notification.message}
                    </p>
                </div>
                {time(isExpanded ? 'sm:hidden' : '')}
            </div>
            <div className="flex shrink-0 items-center gap-1.5 self-start">
                {isExpanded && time('max-sm:hidden')}
                {!notification.is_read && (
                    <span
                        className={cn(
                            'size-1.5 rounded-full bg-red-400',
                            !isExpanded && 'mt-1.5',
                            isExpanded && 'max-sm:mt-1.5',
                        )}
                    >
                        <span className="sr-only">Unread</span>
                    </span>
                )}
            </div>
        </li>
    );
}
