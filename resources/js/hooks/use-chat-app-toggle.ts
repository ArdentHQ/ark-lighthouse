import { router } from '@inertiajs/react';
import { useState } from 'react';
import { showNotificationToast } from '@/components/notification-toast';
import type { ChatApp } from '@/types';
import ChatWebhookController from '@/actions/App/Http/Controllers/Settings/ChatWebhookController';

/**
 * Pauses or resumes an app, showing the new state until the server answers.
 */
export function useChatAppToggle(
    app: ChatApp,
    title: string,
    isSavedEnabled: boolean,
): { isEnabled: boolean; isToggling: boolean; handleToggle: () => void } {
    const [pendingEnabled, setPendingEnabled] = useState<boolean | null>(null);
    const isEnabled = pendingEnabled ?? isSavedEnabled;

    const handleToggle = () => {
        const handleFailure = () => {
            showNotificationToast({
                title: "Couldn't save changes",
                message: `Your ${title} settings weren't updated. Please try again.`,
                variant: 'error',
            });

            return false;
        };

        setPendingEnabled(!isEnabled);

        router.put(
            ChatWebhookController.toggle(app),
            { enabled: !isEnabled },
            {
                async: true,
                preserveScroll: true,
                preserveState: true,
                onError: handleFailure,
                onHttpException: handleFailure,
                onNetworkError: handleFailure,
                onFinish: () => setPendingEnabled(null),
            },
        );
    };

    return { isEnabled, isToggling: pendingEnabled !== null, handleToggle };
}
