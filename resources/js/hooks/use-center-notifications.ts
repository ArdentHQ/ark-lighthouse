import { router, useHttp } from '@inertiajs/react';
import { useCallback, useState } from 'react';
import { toast } from 'sonner';
import type { CenterNotification } from '@/types';
import {
    destroy as destroyNotification,
    destroyAll as destroyAllNotifications,
    index as notificationsIndex,
    read as readNotification,
    readAll as readAllNotifications,
} from '@/routes/notifications';
import type { RouteDefinition } from '@/wayfinder';

type CenterNotificationsResponse = {
    notifications: CenterNotification[];
    unread_count: number;
};

type UnreadCountResponse = {
    unread_count: number;
};

export type CenterNotificationsState =
    | { status: 'idle' | 'loading' | 'failed' }
    | {
          status: 'loaded';
          notifications: CenterNotification[];
          unreadCount: number;
          loadedAt: number;
      };

type LoadedState = Extract<CenterNotificationsState, { status: 'loaded' }>;

export type CenterNotificationsActions = {
    load: () => Promise<void>;
    markAsRead: (id: string) => Promise<void>;
    markAllAsRead: () => Promise<void>;
    deleteNotification: (id: string) => Promise<void>;
    deleteAll: () => Promise<boolean>;
};

/**
 * Loads the newest notifications of the notification center on demand, and
 * marks them as read or deletes them, keeping the navbar unread count in step.
 */
export function useCenterNotifications(
    limit?: number,
): { state: CenterNotificationsState } & CenterNotificationsActions {
    const { submit: submitLoad } = useHttp<
        Record<string, never>,
        CenterNotificationsResponse
    >();
    const { submit: submitChange } = useHttp<
        Record<string, never>,
        UnreadCountResponse
    >();
    const [state, setState] = useState<CenterNotificationsState>({
        status: 'idle',
    });

    const load = useCallback(async (): Promise<void> => {
        setState({ status: 'loading' });

        try {
            const response = await submitLoad(
                notificationsIndex(
                    limit === undefined ? undefined : { query: { limit } },
                ),
            );

            setState(
                response === undefined
                    ? { status: 'failed' }
                    : {
                          status: 'loaded',
                          notifications: response.notifications,
                          unreadCount: response.unread_count,
                          loadedAt: Date.now(),
                      },
            );
        } catch {
            setState({ status: 'failed' });
        }
    }, [submitLoad, limit]);

    /**
     * Sends a change and, once it lands, applies it to the loaded list and
     * the shared unread count. Returns whether the change went through.
     */
    const change = useCallback(
        async (
            route: RouteDefinition<'post' | 'delete'>,
            update: (
                notifications: CenterNotification[],
            ) => CenterNotification[],
            failureMessage: string,
        ): Promise<boolean> => {
            try {
                const response = await submitChange(route);

                if (response === undefined) {
                    toast.error(failureMessage);

                    return false;
                }

                setState((current) =>
                    current.status === 'loaded'
                        ? ({
                              ...current,
                              notifications: update(current.notifications),
                              unreadCount: response.unread_count,
                          } satisfies LoadedState)
                        : current,
                );
                router.replaceProp(
                    'unreadNotificationsCount',
                    response.unread_count,
                );

                return true;
            } catch {
                toast.error(failureMessage);

                return false;
            }
        },
        [submitChange],
    );

    const markAsRead = useCallback(
        async (id: string): Promise<void> => {
            await change(
                readNotification(id),
                (notifications) =>
                    notifications.map((notification) =>
                        notification.id === id
                            ? { ...notification, is_read: true }
                            : notification,
                    ),
                "Couldn't mark the notification as read.",
            );
        },
        [change],
    );

    const markAllAsRead = useCallback(async (): Promise<void> => {
        await change(
            readAllNotifications(),
            (notifications) =>
                notifications.map((notification) => ({
                    ...notification,
                    is_read: true,
                })),
            "Couldn't mark the notifications as read.",
        );
    }, [change]);

    const deleteNotification = useCallback(
        async (id: string): Promise<void> => {
            await change(
                destroyNotification(id),
                (notifications) =>
                    notifications.filter(
                        (notification) => notification.id !== id,
                    ),
                "Couldn't delete the notification.",
            );
        },
        [change],
    );

    const deleteAll = useCallback(
        (): Promise<boolean> =>
            change(
                destroyAllNotifications(),
                () => [],
                "Couldn't delete the notifications.",
            ),
        [change],
    );

    return {
        state,
        load,
        markAsRead,
        markAllAsRead,
        deleteNotification,
        deleteAll,
    };
}
