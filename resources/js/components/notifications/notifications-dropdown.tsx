import { usePage } from '@inertiajs/react';
import { useState } from 'react';
import BellIcon from '@/../images/icons/bell.svg?react';
import { NotificationItem } from '@/components/notifications/notification-item';
import { NotificationsEmptyState } from '@/components/notifications/notifications-empty-state';
import { NotificationsPanel } from '@/components/notifications/notifications-panel';
import { Button } from '@/components/ui/button';
import {
    DropdownMenu,
    DropdownMenuContent,
    DropdownMenuTrigger,
} from '@/components/ui/dropdown-menu';
import { Skeleton } from '@/components/ui/skeleton';
import { useCenterNotifications } from '@/hooks/use-center-notifications';
import type { CenterNotificationsState } from '@/hooks/use-center-notifications';

const LATEST_COUNT = 3;

/**
 * The navbar bell, with a dot while there are unread notifications, that
 * opens the newest notifications.
 */
export function NotificationsDropdown() {
    const { unreadNotificationsCount } = usePage().props;
    const { state, load, markAsRead } = useCenterNotifications(LATEST_COUNT);
    const [isOpen, setIsOpen] = useState(false);
    const [isPanelOpen, setIsPanelOpen] = useState(false);

    const hasUnread = unreadNotificationsCount > 0;

    const handleOpenChange = (open: boolean) => {
        setIsOpen(open);

        if (open) {
            void load();
        }
    };

    const handleViewMore = () => {
        setIsOpen(false);
        setIsPanelOpen(true);
    };

    return (
        <>
            <DropdownMenu
                modal={false}
                open={isOpen}
                onOpenChange={handleOpenChange}
            >
                <DropdownMenuTrigger
                    aria-label={
                        hasUnread
                            ? `Notifications, ${unreadNotificationsCount} unread`
                            : 'Notifications'
                    }
                    className="relative flex size-8 cursor-pointer items-center justify-center rounded border border-gray-300 text-gray-700 outline-none transition-default hover:bg-gray-200 hover:text-gray-900 focus-visible:ring-3 focus-visible:ring-blue-600/50 dark:border-dark-700 dark:text-dark-200 dark:hover:bg-dark-700 dark:hover:text-dark-50"
                >
                    <span className="flex size-4 items-center justify-center">
                        <BellIcon aria-hidden="true" />
                    </span>
                    {hasUnread && (
                        <span
                            aria-hidden="true"
                            className="absolute top-0.75 right-1.25 flex size-1.5"
                        >
                            <span className="absolute -inset-0.75 animate-pulse rounded-full bg-red-100 motion-reduce:animate-none dark:bg-red-800" />
                            <span className="relative size-1.5 rounded-full bg-red-400" />
                        </span>
                    )}
                </DropdownMenuTrigger>
                <DropdownMenuContent
                    align="end"
                    alignOffset={-16}
                    sideOffset={18}
                    collisionPadding={7}
                    className="flex w-[calc(100vw-0.875rem)] flex-col gap-3 rounded-lg border-gray-300 bg-white px-2 pt-3 pb-2 shadow-[0px_5px_2px_rgba(92,102,114,0.01),0px_3px_2px_rgba(92,102,114,0.05),0px_1px_1px_rgba(92,102,114,0.09),0px_0px_1px_rgba(92,102,114,0.1)] sm:w-91.5 sm:rounded-xl dark:border-dark-600 dark:bg-dark-900"
                >
                    <div className="flex items-end justify-between px-2 sm:px-4">
                        <p className="text-base leading-6 font-semibold text-gray-900 dark:text-dark-50">
                            Notifications
                        </p>
                        <Button
                            type="button"
                            variant="link"
                            onClick={handleViewMore}
                            className="-mr-2"
                        >
                            View more
                        </Button>
                    </div>
                    <NotificationsDropdownBody
                        state={state}
                        onRetry={() => void load()}
                        onRead={(id) => void markAsRead(id)}
                    />
                </DropdownMenuContent>
            </DropdownMenu>
            <NotificationsPanel
                open={isPanelOpen}
                onOpenChange={setIsPanelOpen}
            />
        </>
    );
}

type NotificationsDropdownBodyProperties = {
    state: CenterNotificationsState;
    onRetry: () => void;
    onRead: (id: string) => void;
};

function NotificationsDropdownBody({
    state,
    onRetry,
    onRead,
}: NotificationsDropdownBodyProperties) {
    if (state.status === 'failed') {
        return (
            <p className="px-4 pb-2 text-sm leading-5 text-gray-700 dark:text-dark-200">
                Couldn't load notifications.{' '}
                <button
                    type="button"
                    onClick={onRetry}
                    className="cursor-pointer rounded font-semibold text-blue-600 underline outline-none focus-visible:ring-3 focus-visible:ring-blue-600/50 dark:text-dark-blue-400"
                >
                    Try again
                </button>
            </p>
        );
    }

    if (state.status !== 'loaded') {
        return (
            <ul
                aria-busy="true"
                aria-label="Loading notifications"
                className="overflow-hidden rounded border border-gray-300 sm:rounded-lg dark:border-dark-700"
            >
                {Array.from({ length: LATEST_COUNT }, (_, index) => (
                    <li
                        key={index}
                        className="flex gap-3 p-3 not-last:border-b not-last:border-gray-300 sm:px-4 dark:not-last:border-dark-700"
                    >
                        <Skeleton className="size-7 rounded-lg bg-gray-200 dark:bg-dark-700" />
                        <div className="flex flex-1 flex-col gap-1.5 py-0.5">
                            <Skeleton className="h-3.5 w-26 rounded bg-gray-200 dark:bg-dark-700" />
                            <Skeleton className="h-3.5 w-full rounded bg-gray-200 dark:bg-dark-700" />
                        </div>
                    </li>
                ))}
            </ul>
        );
    }

    if (state.notifications.length === 0) {
        return (
            <div className="px-4 pb-4">
                <NotificationsEmptyState />
            </div>
        );
    }

    return (
        <ul className="overflow-hidden rounded border border-gray-300 sm:rounded-lg dark:border-dark-700">
            {state.notifications.map((notification) => (
                <NotificationItem
                    key={notification.id}
                    notification={notification}
                    now={state.loadedAt}
                    onRead={onRead}
                />
            ))}
        </ul>
    );
}
