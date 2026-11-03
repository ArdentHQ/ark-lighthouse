import { NotificationKindIcon } from '@/components/notifications/notification-kind-icon';
import { formatNotificationTime } from '@/lib/dates';
import { cn } from '@/lib/utils';
import type { CenterNotification } from '@/types';

type NotificationItemProperties = {
    notification: CenterNotification;
    now: number;
};

/**
 * A notification as listed in the navbar dropdown: icon, title, a two line
 * preview of the message and when it arrived, with a dot while unread.
 */
export function NotificationItem({
    notification,
    now,
}: NotificationItemProperties) {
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
                    <p className="flex items-center gap-2 text-sm leading-5 font-semibold text-gray-900">
                        <NotificationKindIcon
                            kind={notification.kind}
                            isInline
                            className="sm:hidden"
                        />
                        {notification.title}
                    </p>
                    <p className="line-clamp-2 text-xs leading-4 text-gray-700 sm:text-sm sm:leading-5">
                        {notification.message}
                    </p>
                </div>
                <time
                    dateTime={notification.created_at}
                    className="text-xs leading-4 font-medium text-gray-700"
                >
                    {formatNotificationTime(notification.created_at, now)}
                </time>
            </div>
            {!notification.is_read && (
                <span className="mt-1.5 size-1.5 shrink-0 rounded-full bg-red-400">
                    <span className="sr-only">Unread</span>
                </span>
            )}
        </li>
    );
}
