import { router } from '@inertiajs/react';
import type { SubmitEvent } from 'react';
import { useId, useState } from 'react';
import { AuthInput } from '@/components/auth/auth-input';
import { showNotificationToast } from '@/components/notification-toast';
import { SettingsSwitch } from '@/components/settings/settings-switch';
import { Button } from '@/components/ui/button';
import {
    Tooltip,
    TooltipContent,
    TooltipTrigger,
} from '@/components/ui/tooltip';
import { cn } from '@/lib/utils';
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
        <div className="flex flex-col gap-1 sm:p-2">
            {CHAT_WEBHOOK_APPS.map((details) => (
                <ChatWebhookSettingsItem
                    key={details.app}
                    {...details}
                    settings={webhooks[details.app]}
                />
            ))}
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
    const [pendingEnabled, setPendingEnabled] = useState<boolean | null>(null);
    const [isSaving, setIsSaving] = useState(false);
    const [isChecking, setIsChecking] = useState(false);

    const isEnabled = pendingEnabled ?? settings.enabled;
    const trimmedUrl = url.trim();
    const hasSavedUrl = savedUrl !== '';
    const hasUrl = trimmedUrl !== '';
    const canSave =
        hasUrl && (trimmedUrl !== savedUrl || !settings.enabled) && !isSaving;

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
                onFinish: () => setIsChecking(false),
            },
        );
    };

    return (
        <form
            onSubmit={handleSubmit}
            className={cn(
                'flex flex-col gap-3 rounded-lg border px-4 py-3 transition-default',
                isEnabled
                    ? 'border-blue-200 bg-gray-100'
                    : 'border-gray-300 bg-white',
            )}
        >
            <div className="grid grid-cols-[1fr_auto] gap-x-2 gap-y-0.5">
                <span
                    id={`${fieldId}-title`}
                    className={cn(
                        'text-sm leading-5 font-medium sm:text-base sm:leading-6 sm:font-semibold',
                        isEnabled ? 'text-blue-600' : 'text-gray-900',
                    )}
                >
                    {title}
                </span>
                {hasSavedUrl ? (
                    <SettingsSwitch
                        aria-labelledby={`${fieldId}-title`}
                        isChecked={isEnabled}
                        disabled={pendingEnabled !== null}
                        onClick={handleToggle}
                        className="row-span-2 self-start sm:mt-0.5"
                    />
                ) : (
                    <Tooltip>
                        <TooltipTrigger asChild>
                            <span
                                tabIndex={0}
                                className="row-span-2 inline-flex self-start rounded-full outline-none focus-visible:ring-3 focus-visible:ring-blue-600/50 sm:mt-0.5"
                            >
                                <SettingsSwitch
                                    aria-labelledby={`${fieldId}-title`}
                                    isChecked={false}
                                    disabled
                                />
                            </span>
                        </TooltipTrigger>
                        <TooltipContent>
                            Save a webhook URL to turn notifications on
                        </TooltipContent>
                    </Tooltip>
                )}
                <span className="text-xs leading-4 text-gray-700 sm:text-sm sm:leading-5">
                    {description}
                </span>
            </div>

            <div className="flex flex-col gap-1">
                <label
                    htmlFor={`${fieldId}-url`}
                    className="text-sm leading-5 font-medium text-gray-700"
                >
                    Webhook URL
                </label>
                <div className="flex flex-col gap-2 sm:flex-row">
                    <div className="flex-1">
                        <AuthInput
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
