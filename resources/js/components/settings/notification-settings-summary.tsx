import type { ComponentType, ReactNode, SVGProps } from 'react';
import AlarmBellRingIcon from '@/../images/icons/alarm-bell-ring.svg?react';
import DoubleCheckIcon from '@/../images/icons/double-check.svg?react';
import { CHAT_APP_TITLES } from '@/components/settings/delivery-channels-list';
import type { NotificationPreference } from '@/components/settings/notification-preferences';
import { PREFERENCES_WITHOUT_DELEGATES } from '@/components/settings/notification-preferences';
import { SettingsRow } from '@/components/settings/settings-row';
import { Button } from '@/components/ui/button';
import type { ChatApp, ChatWebhooks, NotificationPreferences } from '@/types';

type NotificationSettingsSummaryProperties = {
    isAvailable: boolean;
    preferences: NotificationPreferences;
    notifyByEmail: boolean;
    chatWebhooks: ChatWebhooks;
    onManage: () => void;
};

type NotificationSettingsSummaryRowProperties = {
    icon: ComponentType<SVGProps<SVGSVGElement>>;
    label: string;
    children: ReactNode;
};

/**
 * How many notification types are on and which channels deliver them, with
 * the mandatory network upgrades and in-app channel always counted.
 */
export function NotificationSettingsSummary({
    isAvailable,
    preferences,
    notifyByEmail,
    chatWebhooks,
    onManage,
}: NotificationSettingsSummaryProperties) {
    const optionalStates = Object.entries(preferences) as [
        NotificationPreference,
        boolean,
    ][];
    const enabledCount =
        1 +
        optionalStates.filter(
            ([preference, isEnabled]) =>
                isEnabled &&
                (isAvailable ||
                    PREFERENCES_WITHOUT_DELEGATES.includes(preference)),
        ).length;
    const totalCount = 1 + optionalStates.length;
    const channels = [
        'In-app',
        ...(notifyByEmail ? ['Email'] : []),
        ...(Object.keys(CHAT_APP_TITLES) as ChatApp[])
            .filter((app) => isAvailable && chatWebhooks[app]?.enabled)
            .map((app) => CHAT_APP_TITLES[app]),
    ];

    return (
        <div className="flex flex-col gap-3">
            <div className="sm:px-4">
                <SettingsRow
                    title="Notification preferences"
                    description="Manage which alerts you receive and how they're delivered."
                    action={
                        <Button variant="secondary" onClick={onManage}>
                            Manage
                        </Button>
                    }
                />
            </div>
            <dl className="flex flex-col rounded-lg border border-gray-300 dark:border-dark-700">
                <NotificationSettingsSummaryRow
                    icon={DoubleCheckIcon}
                    label="Notification types"
                >
                    {enabledCount} of {totalCount} enabled
                </NotificationSettingsSummaryRow>
                <NotificationSettingsSummaryRow
                    icon={AlarmBellRingIcon}
                    label="Delivery channels"
                >
                    <ul className="flex flex-wrap justify-end gap-1">
                        {channels.map((channel) => (
                            <li
                                key={channel}
                                className="rounded border border-gray-300 px-2 py-0.5 text-xs leading-4 font-semibold text-gray-700 dark:border-dark-700 dark:text-dark-200"
                            >
                                {channel}
                            </li>
                        ))}
                    </ul>
                </NotificationSettingsSummaryRow>
            </dl>
        </div>
    );
}

function NotificationSettingsSummaryRow({
    icon: Icon,
    label,
    children,
}: NotificationSettingsSummaryRowProperties) {
    return (
        <div className="flex min-h-10 items-center justify-between gap-2 px-4 py-2 not-last:border-b not-last:border-gray-300 dark:not-last:border-dark-700">
            <dt className="flex items-center gap-2 text-sm leading-5 font-medium text-gray-700 dark:text-dark-200">
                <Icon aria-hidden="true" className="size-4 shrink-0" />
                {label}
            </dt>
            <dd className="text-sm leading-5 font-medium text-gray-700 dark:text-dark-200">
                {children}
            </dd>
        </div>
    );
}
