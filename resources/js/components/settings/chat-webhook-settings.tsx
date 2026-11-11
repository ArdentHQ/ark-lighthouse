import { router, useForm } from '@inertiajs/react';
import type { SubmitEvent } from 'react';
import { useId, useState } from 'react';
import { AuthInput } from '@/components/auth/auth-input';
import { SettingsSwitch } from '@/components/settings/settings-switch';
import { Button } from '@/components/ui/button';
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
    const [isChecking, setIsChecking] = useState(false);
    const form = useForm({
        enabled: settings.enabled,
        destination: { url: settings.destination?.url ?? '' },
    });

    const url = form.data.destination.url;
    const urlError = form.errors['destination.url'];
    const hasUrl = url.trim() !== '';
    const canSave = form.isDirty && !form.processing;
    const canCheck = hasUrl && !isChecking;

    const handleToggle = () => {
        form.setData('enabled', !form.data.enabled);
        form.clearErrors('destination.url');
    };

    const handleSubmit = (event: SubmitEvent<HTMLFormElement>) => {
        event.preventDefault();

        form.submit(ChatWebhookController.update(app), {
            preserveScroll: true,
            onSuccess: () => form.setDefaults(),
        });
    };

    const handleCheck = () => {
        router.post(
            ChatWebhookController.check(app),
            { destination: { url } },
            {
                preserveScroll: true,
                preserveState: true,
                onStart: () => {
                    setIsChecking(true);
                    form.clearErrors('destination.url');
                },
                onError: (errors) =>
                    form.setError('destination.url', errors['destination.url']),
                onFinish: () => setIsChecking(false),
            },
        );
    };

    return (
        <form
            onSubmit={handleSubmit}
            className={cn(
                'flex flex-col gap-3 rounded-lg border px-4 py-3 transition-default',
                form.data.enabled
                    ? 'border-blue-200 bg-gray-100'
                    : 'border-gray-300 bg-white',
            )}
        >
            <div className="grid grid-cols-[1fr_auto] gap-x-2 gap-y-0.5">
                <span
                    id={`${fieldId}-title`}
                    className={cn(
                        'text-sm leading-5 font-medium sm:text-base sm:leading-6 sm:font-semibold',
                        form.data.enabled ? 'text-blue-600' : 'text-gray-900',
                    )}
                >
                    {title}
                </span>
                <SettingsSwitch
                    aria-labelledby={`${fieldId}-title`}
                    isChecked={form.data.enabled}
                    onClick={handleToggle}
                    className="row-span-2 self-start sm:mt-0.5"
                />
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
                                form.setData(
                                    'destination.url',
                                    event.target.value,
                                );
                                form.clearErrors('destination.url');
                            }}
                            placeholder={placeholder}
                            error={urlError}
                        />
                    </div>
                    <div className="flex gap-2 max-sm:*:flex-1">
                        <Button
                            type="button"
                            variant="secondary"
                            disabled={!canCheck}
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
                            Save
                        </Button>
                    </div>
                </div>
            </div>
        </form>
    );
}
