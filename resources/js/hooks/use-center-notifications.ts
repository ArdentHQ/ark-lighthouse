import { useHttp } from '@inertiajs/react';
import { useCallback, useState } from 'react';
import { index as notificationsIndex } from '@/routes/notifications';
import type { CenterNotification } from '@/types';

type CenterNotificationsResponse = {
    notifications: CenterNotification[];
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

/**
 * Loads the newest notifications of the notification center on demand.
 */
export function useCenterNotifications(limit?: number): {
    state: CenterNotificationsState;
    load: () => Promise<void>;
} {
    const { submit } = useHttp<
        Record<string, never>,
        CenterNotificationsResponse
    >();
    const [state, setState] = useState<CenterNotificationsState>({
        status: 'idle',
    });

    const load = useCallback(async (): Promise<void> => {
        setState({ status: 'loading' });

        try {
            const response = await submit(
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
    }, [submit, limit]);

    return { state, load };
}
