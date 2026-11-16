export type NotificationPreferences = {
    notify_releases: boolean;
    notify_milestone_reminders: boolean;
    notify_missed_blocks: boolean;
    notify_active_set_changes: boolean;
};

export type ChatWebhookApp = 'slack' | 'discord';

export type ChatApp = ChatWebhookApp | 'telegram';

export type ChatWebhookSettings = {
    enabled: boolean;
    destination: { url: string } | null;
};

export type TelegramSettings = {
    enabled: boolean;
    destination: { chat_id: string; chat_title: string } | null;
};

/**
 * Only the apps the deployment offers are present.
 */
export type ChatWebhooks = Partial<
    Record<ChatWebhookApp, ChatWebhookSettings> & { telegram: TelegramSettings }
>;
