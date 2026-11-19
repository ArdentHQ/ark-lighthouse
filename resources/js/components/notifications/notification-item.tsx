import { useEffect, useRef } from 'react';
import type { PointerEvent } from 'react';
import DeleteIcon from '@/../images/icons/delete.svg?react';
import { NotificationKindIcon } from '@/components/notifications/notification-kind-icon';
import { formatNotificationTime } from '@/lib/dates';
import { cn } from '@/lib/utils';
import type { CenterNotification } from '@/types';

type NotificationItemProperties = {
    notification: CenterNotification;
    now: number;
    /** Shows the whole message with the time beside it, as in the side panel. */
    isExpanded?: boolean;
    /** Called once an unread notification is hovered for a moment or tapped. */
    onRead?: (id: string) => void;
    /** Shows a delete button over the icon while the row is hovered. */
    onDelete?: (id: string) => void;
};

const READ_AFTER_HOVER_MS = 500;

/**
 * A notification with its icon, title, message and when it arrived, with a
 * dot while unread. Collapsed, as in the navbar dropdown, the message is cut
 * to two lines and the time sits below it. Hovering an unread notification
 * for half a second, or tapping it, marks it as read.
 */
export function NotificationItem({
    notification,
    now,
    isExpanded = false,
    onRead,
    onDelete,
}: NotificationItemProperties) {
    const readTimeout = useRef<number | undefined>(undefined);

    const canRead = onRead !== undefined && !notification.is_read;

    useEffect(() => () => window.clearTimeout(readTimeout.current), []);

    const handlePointerEnter = (event: PointerEvent<HTMLLIElement>) => {
        if (!canRead || event.pointerType !== 'mouse') {
            return;
        }

        readTimeout.current = window.setTimeout(
            () => onRead(notification.id),
            READ_AFTER_HOVER_MS,
        );
    };

    const handlePointerLeave = () => {
        window.clearTimeout(readTimeout.current);
    };

    const handlePointerUp = (event: PointerEvent<HTMLLIElement>) => {
        if (canRead && event.pointerType !== 'mouse') {
            onRead(notification.id);
        }
    };

    const time = (className: string) => (
        <time
            dateTime={notification.created_at}
            className={cn(
                'text-xs leading-4 font-medium whitespace-nowrap text-gray-700 dark:text-dark-200',
                className,
            )}
        >
            {formatNotificationTime(notification.created_at, now)}
        </time>
    );

    return (
        <li
            onPointerEnter={handlePointerEnter}
            onPointerLeave={handlePointerLeave}
            onPointerUp={handlePointerUp}
            className={cn(
                'group flex gap-3 p-3 transition-default not-last:border-b not-last:border-gray-300 sm:px-4 dark:not-last:border-dark-700',
                notification.is_read
                    ? 'bg-white dark:bg-dark-900'
                    : 'bg-gray-100 dark:bg-dark-800',
                (onRead !== undefined || onDelete !== undefined) &&
                    'hover:bg-gray-200 dark:hover:bg-dark-700',
            )}
        >
            <div className="relative shrink-0 max-sm:hidden">
                <NotificationKindIcon kind={notification.kind} />
                {onDelete !== undefined && (
                    <button
                        type="button"
                        aria-label={`Delete ${notification.title} notification`}
                        onClick={() => onDelete(notification.id)}
                        className="absolute inset-0 flex cursor-pointer items-center justify-center rounded-lg bg-gray-200 opacity-0 outline-none transition-default group-hover:opacity-100 focus-visible:opacity-100 focus-visible:ring-3 focus-visible:ring-red-400/50 dark:bg-dark-700"
                    >
                        <span className="flex size-6 items-center justify-center rounded bg-red-400 text-white transition-default hover:bg-red-600">
                            <DeleteIcon aria-hidden="true" className="size-4" />
                        </span>
                    </button>
                )}
            </div>
            <div className="flex min-w-0 flex-1 flex-col gap-2 sm:gap-0.5">
                <div className="flex flex-col gap-1 sm:gap-0.5">
                    <p className="flex items-center gap-1 text-sm leading-5 font-semibold text-gray-900 dark:text-dark-50">
                        <NotificationKindIcon
                            kind={notification.kind}
                            isInline
                            className="sm:hidden"
                        />
                        {notification.title}
                    </p>
                    <p
                        className={cn(
                            'text-xs leading-4 text-gray-700 sm:text-sm sm:leading-5 dark:text-dark-200',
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
