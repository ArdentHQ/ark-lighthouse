import { router } from '@inertiajs/react';
import { useEffect, useId, useRef, useState } from 'react';
import { showNotificationToast } from '@/components/notification-toast';
import {
    ChatAppHeader,
    chatAppCardClassName,
} from '@/components/settings/chat-app-header';
import { Button } from '@/components/ui/button';
import { useChatAppToggle } from '@/hooks/use-chat-app-toggle';
import type { TelegramSettings } from '@/types';
import ChatWebhookController from '@/actions/App/Http/Controllers/Settings/ChatWebhookController';
import TelegramConnectController from '@/actions/App/Http/Controllers/Settings/TelegramConnectController';

type TelegramSettingsItemProperties = {
    settings: TelegramSettings;
};

const TITLE = 'Telegram';

export function TelegramSettingsItem({
    settings,
}: TelegramSettingsItemProperties) {
    const titleId = useId();
    const pendingConnection = useRef<{ chatId: string | null } | null>(null);
    const [isChecking, setIsChecking] = useState(false);
    const { isEnabled, isToggling, handleToggle } = useChatAppToggle(
        'telegram',
        TITLE,
        settings.enabled,
    );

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
        <div className={chatAppCardClassName(isEnabled)}>
            <ChatAppHeader
                titleId={titleId}
                title={TITLE}
                description="Get notifications from the Lighthouse bot in a private chat or a Telegram group."
                isEnabled={isEnabled}
                isToggling={isToggling}
                isSetUp={isConnected}
                setUpHint="Connect a chat to turn notifications on"
                onToggle={handleToggle}
            />

            {chatTitle && (
                <p className="text-sm leading-5 text-gray-700 dark:text-dark-200">
                    Posting to{' '}
                    <span className="font-semibold text-gray-900 dark:text-dark-50">
                        {chatTitle}
                    </span>
                </p>
            )}

            <div className="flex flex-col gap-2 sm:flex-row">
                <Button asChild variant="secondary" className="sm:h-11">
                    <a
                        href={TelegramConnectController.url('chat')}
                        target="_blank"
                        rel="noreferrer"
                        onClick={handleOpenTelegram}
                    >
                        Connect to my chat
                    </a>
                </Button>
                <Button asChild variant="secondary" className="sm:h-11">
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
                        disabled={isChecking}
                        onClick={handleCheck}
                        className="sm:ml-auto sm:h-11"
                    >
                        Send test
                    </Button>
                )}
            </div>
        </div>
    );
}
