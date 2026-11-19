import { useEffect, useRef, useState } from 'react';
import DeleteIcon from '@/../images/icons/delete.svg?react';
import DoubleCheckIcon from '@/../images/icons/double-check.svg?react';
import StatusWarningIcon from '@/../images/icons/status-warning.svg?react';
import { DeleteAllNotificationsModal } from '@/components/notifications/delete-all-notifications-modal';
import { NotificationItem } from '@/components/notifications/notification-item';
import { NotificationsEmptyState } from '@/components/notifications/notifications-empty-state';
import { SidePanel } from '@/components/side-panel';
import { Button } from '@/components/ui/button';
import {
    Select,
    SelectContent,
    SelectItem,
    SelectTrigger,
    SelectValue,
} from '@/components/ui/select';
import { Skeleton } from '@/components/ui/skeleton';
import { useCenterNotifications } from '@/hooks/use-center-notifications';
import type { CenterNotificationsState } from '@/hooks/use-center-notifications';
import { cn, formatNumber } from '@/lib/utils';
import type { CenterNotification } from '@/types';

type NotificationsFilter = 'all' | 'unread';

const FILTERS: NotificationsFilter[] = ['all', 'unread'];

const FILTER_LABELS: Record<NotificationsFilter, string> = {
    all: 'All',
    unread: 'Unread',
};

const LOADING_ROWS = 3;

type NotificationsPanelProperties = {
    open: boolean;
    onOpenChange: (open: boolean) => void;
};

/**
 * The whole notification history in a side panel, filtered to all or
 * unread notifications. The unread filter keeps listing what was unread when
 * it was picked, so rows don't vanish while they're being read.
 */
export function NotificationsPanel({
    open,
    onOpenChange,
}: NotificationsPanelProperties) {
    const {
        state,
        load,
        markAsRead,
        markAllAsRead,
        deleteNotification,
        deleteAll,
    } = useCenterNotifications();
    const [filter, setFilter] = useState<NotificationsFilter>('all');
    const [unreadIds, setUnreadIds] = useState<ReadonlySet<string>>(
        () => new Set(),
    );
    const [isDeleteAllOpen, setIsDeleteAllOpen] = useState(false);
    const loadRef = useRef(load);

    useEffect(() => {
        loadRef.current = load;
    }, [load]);

    useEffect(() => {
        if (open) {
            void loadRef.current();
        }
    }, [open]);

    const handleOpenChange = (isOpen: boolean) => {
        if (!isOpen) {
            setFilter('all');
        }

        onOpenChange(isOpen);
    };

    const notifications = state.status === 'loaded' ? state.notifications : [];

    const handleFilterChange = (option: NotificationsFilter) => {
        setUnreadIds(
            new Set(
                notifications
                    .filter((notification) => !notification.is_read)
                    .map((notification) => notification.id),
            ),
        );
        setFilter(option);
    };

    const counts: Record<NotificationsFilter, number> = {
        all: notifications.length,
        unread: state.status === 'loaded' ? state.unreadCount : 0,
    };
    const visibleNotifications =
        filter === 'unread'
            ? notifications.filter((notification) =>
                  unreadIds.has(notification.id),
              )
            : notifications;

    return (
        <SidePanel
            open={open}
            onOpenChange={handleOpenChange}
            title="Notifications"
            className="sm:max-w-none md:max-w-150"
            bodyClassName="px-6 pt-0"
            onOpenAutoFocus={(event) => {
                event.preventDefault();
                (event.currentTarget as HTMLElement | null)?.focus();
            }}
            toolbar={
                <NotificationsToolbar
                    filter={filter}
                    counts={counts}
                    onFilterChange={handleFilterChange}
                    onMarkAllAsRead={() => void markAllAsRead()}
                    onDeleteAll={() => setIsDeleteAllOpen(true)}
                />
            }
        >
            <NotificationsPanelBody
                state={state}
                notifications={visibleNotifications}
                onRetry={() => void load()}
                onRead={(id) => void markAsRead(id)}
                onDelete={(id) => void deleteNotification(id)}
            />
            <DeleteAllNotificationsModal
                open={isDeleteAllOpen}
                onOpenChange={setIsDeleteAllOpen}
                count={counts.all}
                onConfirm={deleteAll}
            />
        </SidePanel>
    );
}

type NotificationsToolbarProperties = {
    filter: NotificationsFilter;
    counts: Record<NotificationsFilter, number>;
    onFilterChange: (filter: NotificationsFilter) => void;
    onMarkAllAsRead: () => void;
    onDeleteAll: () => void;
};

function NotificationsToolbar({
    filter,
    counts,
    onFilterChange,
    onMarkAllAsRead,
    onDeleteAll,
}: NotificationsToolbarProperties) {
    return (
        <div className="flex shrink-0 flex-col items-center gap-2 px-6 pt-4 pb-2 sm:flex-row sm:justify-between">
            <div
                role="tablist"
                aria-label="Filter notifications"
                className="flex gap-1 rounded-xl bg-gray-200 p-1 max-md:hidden dark:bg-dark-950"
            >
                {FILTERS.map((option) => (
                    <button
                        key={option}
                        type="button"
                        role="tab"
                        aria-selected={option === filter}
                        disabled={counts.all === 0}
                        onClick={() => onFilterChange(option)}
                        className={cn(
                            'flex cursor-pointer items-center gap-1 rounded-lg px-2 py-1 text-sm leading-5 font-semibold outline-none transition-default focus-visible:ring-3 focus-visible:ring-blue-600/50 disabled:cursor-not-allowed',
                            option === filter
                                ? 'bg-white text-gray-900 dark:bg-dark-800 dark:text-dark-50'
                                : counts[option] === 0
                                  ? 'text-gray-500 enabled:hover:bg-gray-300 dark:text-dark-500 dark:enabled:hover:bg-dark-800/60'
                                  : 'text-gray-700 hover:bg-gray-300 hover:text-gray-900 dark:text-dark-50 dark:hover:bg-dark-800/60',
                        )}
                    >
                        {FILTER_LABELS[option]}
                        <span
                            className={
                                option === filter
                                    ? 'text-gray-900 dark:text-dark-50'
                                    : 'text-gray-500 dark:text-dark-200'
                            }
                        >
                            {formatNumber(counts[option])}
                        </span>
                    </button>
                ))}
            </div>

            <Select
                value={filter}
                disabled={counts.all === 0}
                onValueChange={(value) =>
                    onFilterChange(value as NotificationsFilter)
                }
            >
                <SelectTrigger
                    aria-label="Filter notifications"
                    className="h-9 w-full cursor-pointer rounded border-gray-400 bg-white py-2 pr-2 pl-4 text-sm leading-5 text-gray-900 shadow-none focus-visible:ring-3 focus-visible:ring-blue-600/50 disabled:cursor-not-allowed disabled:bg-gray-100 disabled:text-gray-500 disabled:opacity-100 sm:w-35 md:hidden dark:border-dark-700 dark:bg-dark-900 dark:text-dark-50 dark:hover:bg-dark-900 dark:disabled:bg-dark-800 dark:disabled:text-dark-500 [&_svg]:mx-1 [&_svg]:size-3 [&_svg]:text-gray-700 [&_svg]:opacity-100 dark:[&_svg]:text-dark-200"
                >
                    <SelectValue />
                </SelectTrigger>
                <SelectContent className="rounded-lg border-gray-300 bg-white dark:border-dark-700 dark:bg-dark-900">
                    {FILTERS.map((option) => (
                        <SelectItem
                            key={option}
                            value={option}
                            className="cursor-pointer rounded px-3 py-2 text-gray-700 transition-default focus:bg-gray-100 focus:text-gray-700 data-[state=checked]:bg-blue-100 data-[state=checked]:text-blue-600 dark:text-dark-200 dark:focus:bg-dark-800 dark:focus:text-dark-50 dark:data-[state=checked]:bg-dark-blue-800 dark:data-[state=checked]:text-dark-blue-400 [&>span:first-child]:hidden"
                        >
                            {FILTER_LABELS[option]}{' '}
                            {formatNumber(counts[option])}
                        </SelectItem>
                    ))}
                </SelectContent>
            </Select>

            <div className="flex items-center gap-2">
                <Button
                    type="button"
                    variant="link"
                    disabled={counts.unread === 0}
                    onClick={onMarkAllAsRead}
                    className="disabled:bg-transparent"
                >
                    <DoubleCheckIcon aria-hidden="true" />
                    Mark all as read
                </Button>
                <span
                    aria-hidden="true"
                    className="h-4 w-px bg-gray-300 dark:bg-dark-700"
                />
                <Button
                    type="button"
                    variant="link"
                    disabled={counts.all === 0}
                    onClick={onDeleteAll}
                    className="disabled:bg-transparent"
                >
                    <DeleteIcon aria-hidden="true" />
                    Delete all
                </Button>
            </div>
        </div>
    );
}

type NotificationsPanelBodyProperties = {
    state: CenterNotificationsState;
    notifications: CenterNotification[];
    onRetry: () => void;
    onRead: (id: string) => void;
    onDelete: (id: string) => void;
};

function NotificationsPanelBody({
    state,
    notifications,
    onRetry,
    onRead,
    onDelete,
}: NotificationsPanelBodyProperties) {
    if (state.status === 'failed') {
        return (
            <div
                role="alert"
                className="flex flex-1 flex-col items-center justify-center gap-0.5 text-center"
            >
                <p className="flex items-center gap-2 text-sm leading-5 font-semibold text-yellow-900 dark:text-yellow-600">
                    <StatusWarningIcon aria-hidden="true" className="size-4" />
                    Couldn't load notifications
                </p>
                <p className="text-sm leading-5 text-gray-700 dark:text-dark-200">
                    Something went wrong while loading your notifications.
                    Please{' '}
                    <button
                        type="button"
                        onClick={onRetry}
                        className="cursor-pointer rounded font-semibold text-blue-600 underline outline-none hover:text-blue-700 focus-visible:ring-3 focus-visible:ring-blue-600/50 dark:text-dark-blue-400 dark:hover:text-dark-blue-500"
                    >
                        try again
                    </button>
                    .
                </p>
            </div>
        );
    }

    if (state.status !== 'loaded') {
        return (
            <ul
                aria-busy="true"
                aria-label="Loading notifications"
                className="shrink-0 rounded-xl border border-gray-300 dark:border-dark-700"
            >
                {Array.from({ length: LOADING_ROWS }, (_, index) => (
                    <li
                        key={index}
                        className="flex gap-3 px-4 py-3 not-last:border-b not-last:border-gray-300 dark:not-last:border-dark-700"
                    >
                        <Skeleton className="size-7 rounded-lg bg-gray-200 dark:bg-dark-700" />
                        <div className="flex flex-1 flex-col gap-1.5 py-0.75">
                            <Skeleton className="h-3.5 w-26 rounded bg-gray-200 dark:bg-dark-700" />
                            <Skeleton className="h-3.5 w-full max-w-73 rounded bg-gray-200 dark:bg-dark-700" />
                        </div>
                        <Skeleton className="mt-0.5 h-3 w-5 rounded bg-gray-200 dark:bg-dark-700" />
                    </li>
                ))}
            </ul>
        );
    }

    if (notifications.length === 0) {
        return (
            <div className="flex flex-1 items-center justify-center">
                <NotificationsEmptyState />
            </div>
        );
    }

    return (
        <ul className="shrink-0 overflow-hidden rounded-xl border border-gray-300 dark:border-dark-700">
            {notifications.map((notification) => (
                <NotificationItem
                    key={notification.id}
                    notification={notification}
                    now={state.loadedAt}
                    isExpanded
                    onRead={onRead}
                    onDelete={onDelete}
                />
            ))}
        </ul>
    );
}
