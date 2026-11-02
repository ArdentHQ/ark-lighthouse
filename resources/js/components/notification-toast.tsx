import type { ComponentProps } from 'react';
import { toast } from 'sonner';
import { Notification } from '@/components/notification';

type NotificationToastOptions = {
    title: string;
    message: string;
    variant?: ComponentProps<typeof Notification>['variant'];
};

/**
 * Show a dismissible toast styled as a notification with a title and message.
 */
export function showNotificationToast({
    title,
    message,
    variant = 'info',
}: NotificationToastOptions): void {
    toast.custom((id) => (
        <Notification
            title={title}
            variant={variant}
            onDismiss={() => toast.dismiss(id)}
            className="w-(--width) overflow-hidden rounded-xl"
        >
            {message}
        </Notification>
    ));
}
