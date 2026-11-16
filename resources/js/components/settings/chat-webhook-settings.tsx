import { router } from '@inertiajs/react';
import type { SubmitEvent } from 'react';
import { useId, useState } from 'react';
import { Input } from '@/components/form/input';
import { Label } from '@/components/form/label';
import { showNotificationToast } from '@/components/notification-toast';
import {
    ChatAppHeader,
    chatAppCardClassName,
} from '@/components/settings/chat-app-header';
import { TelegramSettingsItem } from '@/components/settings/telegram-settings-item';
import { Button } from '@/components/ui/button';
import { useChatAppToggle } from '@/hooks/use-chat-app-toggle';
import type {
    ChatWebhookApp,
    ChatWebhookSettings,
    ChatWebhooks,
} from '@/types';
import ChatWebhookController from '@/actions/App/Http/Controllers/Settings/ChatWebhookController';

type ChatWebhookSettingsListProperties = {
    webhooks: ChatWebhooks;
};

type ChatWebhookAppDetails = {
    app: ChatWebhookApp;
    title: string;
    description: string;
    placeholder: string;
};

type ChatWebhookSettingsItemProperties = ChatWebhookAppDetails & {
    settings: ChatWebhookSettings;
};

const CHAT_WEBHOOK_APPS: ChatWebhookAppDetails[] = [
    {
        app: 'slack',
        title: 'Slack',
        description:
            'Post notifications to a Slack channel through an incoming webhook.',
        placeholder: 'https://hooks.slack.com/services/...',
    },
    {
        app: 'discord',
        title: 'Discord',
        description:
            'Post notifications to a Discord channel through a channel webhook.',
        placeholder: 'https://discord.com/api/webhooks/...',
    },
];

export function ChatWebhookSettingsList({
    webhooks,
}: ChatWebhookSettingsListProperties) {
    return (
        <div className="flex flex-col gap-1">
            {CHAT_WEBHOOK_APPS.map((details) => {
                const settings = webhooks[details.app];

                return (
                    settings && (
                        <ChatWebhookSettingsItem
                            key={details.app}
                            {...details}
                            settings={settings}
                        />
                    )
                );
            })}
            {webhooks.telegram && (
                <TelegramSettingsItem settings={webhooks.telegram} />
            )}
        </div>
    );
}

function ChatWebhookSettingsItem({
    app,
    title,
    description,
    placeholder,
    settings,
}: ChatWebhookSettingsItemProperties) {
    const fieldId = useId();
    const savedUrl = settings.destination?.url ?? '';
    const [url, setUrl] = useState(savedUrl);
    const [urlError, setUrlError] = useState<string>();
    const [isSaving, setIsSaving] = useState(false);
    const [isChecking, setIsChecking] = useState(false);
    const { isEnabled, isToggling, handleToggle } = useChatAppToggle(
        app,
        title,
        settings.enabled,
    );

    const trimmedUrl = url.trim();
    const hasSavedUrl = savedUrl !== '';
    const hasUrl = trimmedUrl !== '';
    const canSave =
        hasUrl && (trimmedUrl !== savedUrl || !settings.enabled) && !isSaving;

    const handleSubmit = (event: SubmitEvent<HTMLFormElement>) => {
        event.preventDefault();

        if (!canSave) {
            return;
        }

        router.put(
            ChatWebhookController.update(app),
            { destination: { url: trimmedUrl } },
            {
                async: true,
                preserveScroll: true,
                preserveState: true,
                onStart: () => {
                    setIsSaving(true);
                    setUrlError(undefined);
                },
                onError: (errors) =>
                    setUrlError(
                        errors['destination.url'] ?? errors.destination,
                    ),
                onFinish: () => setIsSaving(false),
            },
        );
    };

    const handleCheck = () => {
        const handleFailure = () => {
            showNotificationToast({
                title: "Couldn't send the test message",
                message: 'Please try again in a moment.',
                variant: 'error',
            });

            return false;
        };

        router.post(
            ChatWebhookController.check(app),
            { destination: { url: trimmedUrl } },
            {
                async: true,
                preserveScroll: true,
                preserveState: true,
                onStart: () => {
                    setIsChecking(true);
                    setUrlError(undefined);
                },
                onError: (errors) => setUrlError(errors['destination.url']),
                onHttpException: handleFailure,
                onNetworkError: handleFailure,
                onFinish: () => setIsChecking(false),
            },
        );
    };

    return (
        <form
            onSubmit={handleSubmit}
            className={chatAppCardClassName(isEnabled)}
        >
            <ChatAppHeader
                titleId={`${fieldId}-title`}
                title={title}
                description={description}
                isEnabled={isEnabled}
                isToggling={isToggling}
                isSetUp={hasSavedUrl}
                setUpHint="Save a webhook URL to turn notifications on"
                onToggle={handleToggle}
            />

            <div className="flex flex-col gap-1">
                <Label htmlFor={`${fieldId}-url`}>Webhook URL</Label>
                <div className="flex flex-col gap-2 sm:flex-row">
                    <div className="flex-1">
                        <Input
                            id={`${fieldId}-url`}
                            type="url"
                            inputMode="url"
                            autoComplete="off"
                            spellCheck={false}
                            value={url}
                            onChange={(event) => {
                                setUrl(event.target.value);
                                setUrlError(undefined);
                            }}
                            placeholder={placeholder}
                            error={urlError}
                        />
                    </div>
                    <div className="flex gap-2 max-sm:*:flex-1">
                        <Button
                            type="button"
                            variant="secondary"
                            disabled={!hasUrl || isChecking}
                            onClick={handleCheck}
                            className="sm:h-11"
                        >
                            Send test
                        </Button>
                        <Button
                            type="submit"
                            disabled={!canSave}
                            className="sm:h-11"
                        >
                            {settings.enabled ? 'Save' : 'Save and enable'}
                        </Button>
                    </div>
                </div>
            </div>
        </form>
    );
}
