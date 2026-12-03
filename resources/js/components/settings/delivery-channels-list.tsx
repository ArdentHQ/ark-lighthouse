import type { ComponentType, SVGProps } from 'react';
import BellIcon from '@/../images/icons/bell.svg?react';
import DiscordIcon from '@/../images/icons/discord.svg?react';
import EmailOpenIcon from '@/../images/icons/email-open.svg?react';
import SlackIcon from '@/../images/icons/slack.svg?react';
import TelegramIcon from '@/../images/icons/telegram.svg?react';
import { Input } from '@/components/form/input';
import { Label } from '@/components/form/label';
import { NotificationPreferenceRow } from '@/components/settings/notification-preference-row';
import { TelegramConnection } from '@/components/settings/telegram-connection';
import type { ChatApp, ChatWebhookApp, TelegramSettings } from '@/types';

export type ChatAppFormData = {
    enabled: boolean;
    url: string;
};

type DeliveryChannelsListProperties = {
    isAvailable: boolean;
    isEmailEnabled: boolean;
    chatApps: Partial<Record<ChatApp, ChatAppFormData>>;
    telegram?: TelegramSettings;
    urlErrors: Partial<Record<ChatWebhookApp, string>>;
    onToggleEmail: () => void;
    onToggle: (app: ChatApp) => void;
    onUrlChange: (app: ChatWebhookApp, url: string) => void;
};

type ChatWebhookAppDetails = {
    app: ChatWebhookApp;
    description: string;
    icon: ComponentType<SVGProps<SVGSVGElement>>;
    placeholder: string;
};

export const CHAT_APP_TITLES: Record<ChatApp, string> = {
    slack: 'Slack',
    discord: 'Discord',
    telegram: 'Telegram',
};

/** Chat apps stay off until their setup guides are published. */
const IS_CHAT_APPS_COMING_SOON = true;

const CHAT_WEBHOOK_APPS: ChatWebhookAppDetails[] = [
    {
        app: 'slack',
        description: 'Send alerts to your Slack channel.',
        icon: SlackIcon,
        placeholder: 'https://hooks.slack.com/services/...',
    },
    {
        app: 'discord',
        description: 'Send alerts to a Discord channel.',
        icon: DiscordIcon,
        placeholder: 'https://discord.com/api/webhooks/...',
    },
];

/**
 * The channels notifications are delivered through. While a chat app is
 * turned on it asks for its webhook URL, or for a chat to connect the
 * Telegram bot to.
 */
export function DeliveryChannelsList({
    isAvailable,
    isEmailEnabled,
    chatApps,
    telegram,
    urlErrors,
    onToggleEmail,
    onToggle,
    onUrlChange,
}: DeliveryChannelsListProperties) {
    return (
        <div className="flex flex-col">
            <NotificationPreferenceRow
                id="delivery_in_app"
                title="In-app"
                description="Notifications inside ARK Lighthouse."
                icon={BellIcon}
                isEnabled
                isLocked={isAvailable}
                isDisabled={!isAvailable}
            />
            <NotificationPreferenceRow
                id="delivery_email"
                title="Email"
                description="Send notifications to your account email."
                icon={EmailOpenIcon}
                isEnabled={isEmailEnabled}
                isDisabled={!isAvailable}
                onToggle={onToggleEmail}
            />
            {CHAT_WEBHOOK_APPS.map(
                ({ app, description, icon, placeholder }) => {
                    const settings = chatApps[app];

                    return (
                        (settings || IS_CHAT_APPS_COMING_SOON) && (
                            <NotificationPreferenceRow
                                key={app}
                                id={`delivery_${app}`}
                                title={CHAT_APP_TITLES[app]}
                                description={description}
                                icon={icon}
                                isEnabled={settings?.enabled ?? false}
                                isDisabled={!isAvailable}
                                isComingSoon={IS_CHAT_APPS_COMING_SOON}
                                onToggle={() => onToggle(app)}
                            >
                                {settings?.enabled && (
                                    <div className="flex flex-col gap-1">
                                        <Label htmlFor={`delivery_${app}_url`}>
                                            {CHAT_APP_TITLES[app]} webhook URL
                                        </Label>
                                        <Input
                                            id={`delivery_${app}_url`}
                                            type="url"
                                            inputMode="url"
                                            autoComplete="off"
                                            spellCheck={false}
                                            value={settings.url}
                                            onChange={(event) =>
                                                onUrlChange(
                                                    app,
                                                    event.target.value,
                                                )
                                            }
                                            placeholder={placeholder}
                                            error={urlErrors[app]}
                                        />
                                    </div>
                                )}
                            </NotificationPreferenceRow>
                        )
                    );
                },
            )}
            {((chatApps.telegram && telegram) || IS_CHAT_APPS_COMING_SOON) && (
                <NotificationPreferenceRow
                    id="delivery_telegram"
                    title={CHAT_APP_TITLES.telegram}
                    description="Connect your Telegram account."
                    icon={TelegramIcon}
                    isEnabled={chatApps.telegram?.enabled ?? false}
                    isDisabled={!isAvailable}
                    isComingSoon={IS_CHAT_APPS_COMING_SOON}
                    onToggle={() => onToggle('telegram')}
                >
                    {chatApps.telegram?.enabled && telegram && (
                        <TelegramConnection settings={telegram} />
                    )}
                </NotificationPreferenceRow>
            )}
        </div>
    );
}
