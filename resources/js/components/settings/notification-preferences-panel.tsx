import { useForm } from '@inertiajs/react';
import type { ReactNode, SubmitEvent } from 'react';
import { showNotificationToast } from '@/components/notification-toast';
import type { ChatAppFormData } from '@/components/settings/delivery-channels-list';
import {
    CHAT_APP_TITLES,
    DeliveryChannelsList,
} from '@/components/settings/delivery-channels-list';
import type { NotificationPreference } from '@/components/settings/notification-preferences';
import { NotificationPreferencesList } from '@/components/settings/notification-preferences';
import { SidePanel } from '@/components/side-panel';
import { Button } from '@/components/ui/button';
import { SheetClose } from '@/components/ui/sheet';
import { Spinner } from '@/components/ui/spinner';
import type {
    ChatApp,
    ChatWebhookApp,
    ChatWebhooks,
    NotificationPreferences,
} from '@/types';
import NotificationController from '@/actions/App/Http/Controllers/Settings/NotificationController';

type NotificationPreferencesPanelProperties = {
    isAvailable: boolean;
    preferences: NotificationPreferences;
    notifyByEmail: boolean;
    chatWebhooks: ChatWebhooks;
    open: boolean;
    onOpenChange: (open: boolean) => void;
};

type NotificationSettingsFormData = NotificationPreferences & {
    notify_by_email: boolean;
    chat_webhooks: Partial<Record<ChatApp, ChatAppFormData>>;
};

const CHAT_APPS: ChatApp[] = ['slack', 'discord', 'telegram'];

const WEBHOOK_APPS: ChatWebhookApp[] = ['slack', 'discord'];

function formData(
    preferences: NotificationPreferences,
    notifyByEmail: boolean,
    chatWebhooks: ChatWebhooks,
): NotificationSettingsFormData {
    return {
        ...preferences,
        notify_by_email: notifyByEmail,
        chat_webhooks: Object.fromEntries(
            CHAT_APPS.flatMap((app) => {
                const settings = chatWebhooks[app];

                if (settings === undefined) {
                    return [];
                }

                const url =
                    settings.destination !== null &&
                    'url' in settings.destination
                        ? settings.destination.url
                        : '';

                return [[app, { enabled: settings.enabled, url }]];
            }),
        ),
    };
}

function showSaveFailedToast(): void {
    showNotificationToast({
        title: "Couldn't save changes",
        message:
            "Your notification settings weren't updated. Please try again.",
        variant: 'error',
    });
}

/**
 * Edits the notification types and delivery channels together, saving them
 * in one go. The server sends a test message to any new webhook URL first.
 */
export function NotificationPreferencesPanel({
    isAvailable,
    preferences,
    notifyByEmail,
    chatWebhooks,
    open,
    onOpenChange,
}: NotificationPreferencesPanelProperties) {
    const form = useForm(formData(preferences, notifyByEmail, chatWebhooks));
    const errors: Partial<Record<string, string>> = form.errors;
    const chatApps = form.data.chat_webhooks;

    const urlErrors = Object.fromEntries(
        WEBHOOK_APPS.map((app) => [
            app,
            errors[`chat_webhooks.${app}.destination.url`] ??
                errors[`chat_webhooks.${app}.destination`],
        ]),
    );
    const isMissingUrl = WEBHOOK_APPS.some(
        (app) => chatApps[app]?.enabled && chatApps[app].url.trim() === '',
    );
    const isMissingTelegramChat =
        chatApps.telegram?.enabled === true &&
        (chatWebhooks.telegram?.destination ?? null) === null;
    const hasUrlError = Object.values(urlErrors).some(
        (error) => error !== undefined,
    );
    const canSubmit =
        isAvailable &&
        form.isDirty &&
        !isMissingUrl &&
        !isMissingTelegramChat &&
        !hasUrlError &&
        !form.processing;

    const handleOpenChange = (isOpen: boolean) => {
        if (!isOpen) {
            const savedData = formData(
                preferences,
                notifyByEmail,
                chatWebhooks,
            );

            form.setDefaults(savedData);
            form.setData(savedData);
            form.clearErrors();
        }

        onOpenChange(isOpen);
    };

    const handleTogglePreference = (preference: NotificationPreference) => {
        form.setData(preference, !form.data[preference]);
    };

    const handleToggleEmail = () => {
        form.setData('notify_by_email', !form.data.notify_by_email);
    };

    const updateChatApp = (app: ChatApp, changes: Partial<ChatAppFormData>) => {
        const settings = chatApps[app];

        if (settings !== undefined) {
            form.setData('chat_webhooks', {
                ...chatApps,
                [app]: { ...settings, ...changes },
            });
            form.clearErrors();
        }
    };

    const handleToggleChatApp = (app: ChatApp) => {
        updateChatApp(app, { enabled: !chatApps[app]?.enabled });
    };

    const handleUrlChange = (app: ChatWebhookApp, url: string) => {
        updateChatApp(app, { url });
    };

    const handleError = (
        submittedErrors: Partial<Record<string, string>>,
    ): void => {
        const failedApps = CHAT_APPS.filter(
            (app) => submittedErrors[`chat_webhooks.${app}`] !== undefined,
        );

        failedApps.forEach((app) =>
            showNotificationToast({
                title: `Couldn't connect to ${CHAT_APP_TITLES[app]}`,
                message: submittedErrors[`chat_webhooks.${app}`] ?? '',
                variant: 'error',
            }),
        );

        const hasInlineError = Object.keys(submittedErrors).some((key) =>
            key.endsWith('.destination.url'),
        );

        if (failedApps.length === 0 && !hasInlineError) {
            showSaveFailedToast();
        }
    };

    const handleSubmit = (event: SubmitEvent<HTMLFormElement>) => {
        event.preventDefault();

        form.transform(({ chat_webhooks, ...data }) => ({
            ...data,
            chat_webhooks: Object.fromEntries(
                Object.entries(chat_webhooks).map(([app, settings]) => [
                    app,
                    {
                        enabled: settings.enabled,
                        destination:
                            settings.enabled && app !== 'telegram'
                                ? { url: settings.url.trim() }
                                : null,
                    },
                ]),
            ),
        }));

        form.submit(NotificationController.update(), {
            preserveScroll: true,
            onSuccess: () => {
                form.setDefaults();
                onOpenChange(false);
            },
            onError: handleError,
            onHttpException: () => {
                showSaveFailedToast();

                return false;
            },
            onNetworkError: () => {
                showSaveFailedToast();

                return false;
            },
        });
    };

    return (
        <SidePanel
            open={open}
            onOpenChange={handleOpenChange}
            title="Notification preferences"
            description="Choose which alerts you receive and how they're delivered."
            onSubmit={handleSubmit}
            footer={
                <>
                    <SheetClose asChild>
                        <Button type="button" variant="secondary">
                            Cancel
                        </Button>
                    </SheetClose>
                    <Button type="submit" disabled={!canSubmit}>
                        {form.processing && <Spinner />}
                        Save Change
                    </Button>
                </>
            }
        >
            <NotificationPreferencesSection title="Notification types">
                <NotificationPreferencesList
                    preferences={form.data}
                    isAvailable={isAvailable}
                    onToggle={handleTogglePreference}
                />
            </NotificationPreferencesSection>
            <NotificationPreferencesSection title="Delivery channels">
                <DeliveryChannelsList
                    isAvailable={isAvailable}
                    isEmailEnabled={form.data.notify_by_email}
                    chatApps={chatApps}
                    telegram={chatWebhooks.telegram}
                    urlErrors={urlErrors}
                    onToggleEmail={handleToggleEmail}
                    onToggle={handleToggleChatApp}
                    onUrlChange={handleUrlChange}
                />
            </NotificationPreferencesSection>
        </SidePanel>
    );
}

function NotificationPreferencesSection({
    title,
    children,
}: {
    title: string;
    children: ReactNode;
}) {
    return (
        <section className="flex flex-col gap-1 px-6">
            <h3 className="text-base leading-6 font-semibold text-gray-700 dark:text-dark-200">
                {title}
            </h3>
            {children}
        </section>
    );
}
