import { router } from '@inertiajs/react';
import { useEffect, useRef, useState } from 'react';
import ChatWebhookController from '@/actions/App/Http/Controllers/Settings/ChatWebhookController';
import TelegramConnectController from '@/actions/App/Http/Controllers/Settings/TelegramConnectController';
import { showNotificationToast } from '@/components/notification-toast';
import { Button } from '@/components/ui/button';
import type { TelegramSettings } from '@/types';

type TelegramConnectionProperties = {
    settings: TelegramSettings;
};

/**
 * Connects the Lighthouse bot to a private chat or a group, picking up the
 * new chat when the user comes back from Telegram.
 */
export function TelegramConnection({ settings }: TelegramConnectionProperties) {
    const pendingConnection = useRef<{ chatId: string | null } | null>(null);
    const [isChecking, setIsChecking] = useState(false);

    const chatId = settings.destination?.chat_id ?? null;
    const chatTitle = settings.destination?.chat_title;
    const isConnected = settings.destination !== null;

    useEffect(() => {
        const handleFocus = () => {
            if (pendingConnection.current) {
                router.reload({ only: ['chatWebhooks'] });
            }
        };

        window.addEventListener('focus', handleFocus);

        return () => window.removeEventListener('focus', handleFocus);
    }, []);

    useEffect(() => {
        if (pendingConnection.current?.chatId !== chatId) {
            pendingConnection.current = null;
        }
    }, [chatId]);

    const handleOpenTelegram = () => {
        pendingConnection.current = { chatId };
    };

    const handleCheck = () => {
        const handleFailure = (
            message = 'Please try again in a moment.',
        ): false => {
            showNotificationToast({
                title: "Couldn't send the test message",
                message,
                variant: 'error',
            });

            return false;
        };

        router.post(
            ChatWebhookController.check('telegram'),
            {},
            {
                async: true,
                preserveScroll: true,
                preserveState: true,
                onStart: () => setIsChecking(true),
                onError: (errors) => handleFailure(errors.destination),
                onHttpException: () => handleFailure(),
                onNetworkError: () => handleFailure(),
                onFinish: () => setIsChecking(false),
            },
        );
    };

    return (
        <div className="flex flex-col gap-2">
            <p className="text-sm leading-5 text-gray-700 dark:text-dark-200">
                {chatTitle ? (
                    <>
                        Posting to{' '}
                        <span className="font-semibold text-gray-900 dark:text-dark-50">
                            {chatTitle}
                        </span>
                    </>
                ) : (
                    'Connect a chat to turn Telegram notifications on.'
                )}
            </p>
            <div className="flex flex-col gap-2 sm:flex-row">
                <Button asChild variant="secondary">
                    <a
                        href={TelegramConnectController.url('chat')}
                        target="_blank"
                        rel="noreferrer"
                        onClick={handleOpenTelegram}
                    >
                        Connect to my chat
                    </a>
                </Button>
                <Button asChild variant="secondary">
                    <a
                        href={TelegramConnectController.url('group')}
                        target="_blank"
                        rel="noreferrer"
                        onClick={handleOpenTelegram}
                    >
                        Add to a group
                    </a>
                </Button>
                {isConnected && (
                    <Button
                        type="button"
                        variant="secondary"
                        disabled={isChecking}
                        onClick={handleCheck}
                        className="sm:ml-auto"
                    >
                        Send test
                    </Button>
                )}
            </div>
        </div>
    );
}
