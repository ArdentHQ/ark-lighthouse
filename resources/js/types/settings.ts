export type NotificationPreferences = {
    notify_releases: boolean;
    notify_milestone_reminders: boolean;
    notify_missed_blocks: boolean;
    notify_active_set_changes: boolean;
};

export type ChatWebhookApp = 'slack' | 'discord';

export type ChatWebhookSettings = {
    enabled: boolean;
    destination: { url: string } | null;
};

export type ChatWebhooks = Record<ChatWebhookApp, ChatWebhookSettings>;
