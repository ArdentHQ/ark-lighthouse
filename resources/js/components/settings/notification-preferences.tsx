import type { NetworkTerms, NotificationPreferences } from '@/types';

import NotificationController from '@/actions/App/Http/Controllers/Settings/NotificationController';
import { SettingsSwitch } from '@/components/settings/settings-switch';
import { cn } from '@/lib/utils';
import { router } from '@inertiajs/react';
import { showNotificationToast } from '@/components/notification-toast';
import { useNetworkTerms } from '@/hooks/use-network-terms';
import { useState } from 'react';

type NotificationPreference = keyof NotificationPreferences;

type NotificationPreferencesProperties = {
    preferences: NotificationPreferences;
};

type NotificationPreferenceRowProperties = {
    id: string;
    title: string;
    description: string;
    isEnabled: boolean;
    isLocked?: boolean;
    onToggle?: () => void;
};

function optionalNotifications(terms: NetworkTerms): {
    preference: NotificationPreference;
    title: string;
    description: string;
}[] {
    return [
        {
            preference: 'notify_milestone_reminders',
            title: 'Milestone Reminder',
            description: `24 hours before a milestone activates, send a reminder if any of your ${terms.plural} is not on the required release yet`,
        },
        {
            preference: 'notify_releases',
            title: 'Regular Releases',
            description:
                'Patch and tooling releases you can install at your own pace.',
        },
        {
            preference: 'notify_missed_blocks',
            title: 'Missed blocks',
            description: `Receive an alert when one of your ${terms.plural} misses a scheduled block.`,
        },
        {
            preference: 'notify_active_set_changes',
            title: 'Active set changes',
            description: `Receive an alert when one of your ${terms.plural} joins or leaves the active set.`,
        },
    ];
}

/**
 * Notification switches that save as soon as they are flipped, reverting
 * when the change can't be saved.
 */
export function NotificationPreferencesList({
    preferences: savedPreferences,
}: NotificationPreferencesProperties) {
    const terms = useNetworkTerms();
    const [preferences, setPreferences] = useState(savedPreferences);
    const optionalNotificationsList = optionalNotifications(terms);

    const handleToggle = (preference: NotificationPreference) => {
        const previousPreferences = preferences;
        const nextPreferences = {
            ...preferences,
            [preference]: !preferences[preference],
        };

        const handleFailure = () => {
            setPreferences(previousPreferences);
            showNotificationToast({
                title: "Couldn't save changes",
                message:
                    "Your notification settings weren't updated. Please try again.",
                variant: 'error',
            });

            return false;
        };

        setPreferences(nextPreferences);

        router.put(NotificationController.update(), nextPreferences, {
            preserveScroll: true,
            preserveState: true,
            onSuccess: () => {
                showNotificationToast({
                    title: 'Notification settings updated',
                    message: 'Your notification preferences have been saved.',
                    variant: 'success',
                });
            },
            onError: handleFailure,
            onHttpException: handleFailure,
            onNetworkError: handleFailure,
        });
    };

    return (
        <div className="flex flex-col gap-1">
            <NotificationPreferenceRow
                id="notify_mandatory_releases"
                title="Network Upgrade"
                description="A new release that changes consensus or milestone behaviour."
                isEnabled
                isLocked
            />
            {optionalNotificationsList.map(
                ({ preference, title, description }) => (
                    <NotificationPreferenceRow
                        key={preference}
                        id={preference}
                        title={title}
                        description={description}
                        isEnabled={preferences[preference]}
                        onToggle={() => handleToggle(preference)}
                    />
                ),
            )}
        </div>
    );
}

function NotificationPreferenceRow({
    id,
    title,
    description,
    isEnabled,
    isLocked = false,
    onToggle,
}: NotificationPreferenceRowProperties) {
    return (
        <label
            htmlFor={id}
            className={cn(
                'group/preference grid grid-cols-[1fr_auto] gap-x-1 gap-y-2 rounded-lg border px-4 py-2 transition-default sm:gap-x-2 sm:gap-y-0.5 dark:border-dark-700',
                isEnabled
                    ? 'border-blue-200 bg-gray-100 dark:bg-dark-950'
                    : 'border-gray-300 bg-white dark:bg-dark-900',
                !isLocked && 'cursor-pointer',
                !isLocked &&
                    isEnabled &&
                    'hover:bg-blue-100 dark:hover:bg-dark-950',
            )}
        >
            <span
                id={`${id}-title`}
                className={cn(
                    'text-sm leading-5 font-medium sm:max-w-105 sm:text-base sm:leading-6 sm:font-semibold',
                    isEnabled ? 'text-blue-600' : 'text-gray-900',
                    'dark:text-dark-50',
                )}
            >
                {title}
            </span>
            <span className="flex shrink-0 items-center gap-2 self-center sm:row-span-2 sm:self-start sm:pt-0.5">
                {isLocked && (
                    <span className="text-xs leading-4 font-medium text-blue-300 dark:text-dark-500">
                        Always on
                    </span>
                )}
                <SettingsSwitch
                    id={id}
                    aria-labelledby={`${id}-title`}
                    isChecked={isEnabled}
                    isLocked={isLocked}
                    onClick={onToggle}
                    className={cn(
                        'relative inline-flex h-5 w-8.5 shrink-0 cursor-pointer rounded-full outline-none transition-default focus-visible:ring-3 focus-visible:ring-blue-600/50 disabled:cursor-not-allowed',
                        isLocked
                            ? 'bg-blue-200 dark:bg-dark-950 dark:inset-ring dark:inset-ring-dark-800'
                            : isEnabled
                              ? 'bg-blue-600 dark:bg-dark-blue-500'
                              : 'bg-gray-300 dark:bg-dark-950 dark:inset-ring dark:inset-ring-dark-800',
                        !isLocked &&
                            'dark:group-hover/preference:bg-dark-blue-600 dark:group-hover/preference:inset-ring-0',
                    )}
                >
                    <span
                        aria-hidden="true"
                        className={cn(
                            'absolute top-0.5 left-0.5 size-4 rounded-full transition-transform duration-200',
                            isLocked
                                ? 'bg-blue-100 dark:bg-dark-500'
                                : isEnabled
                                  ? 'bg-white dark:bg-dark-blue-100'
                                  : 'bg-white dark:bg-dark-300',
                            !isLocked &&
                                'dark:group-hover/preference:bg-dark-blue-50',
                            isEnabled && 'translate-x-3.5',
                        )}
                    />
                </SettingsSwitch>
            </span>
            <span className="col-span-2 text-xs leading-4 text-gray-700 sm:col-span-1 sm:max-w-105 sm:text-sm sm:leading-5 dark:text-dark-200">
                {description}
            </span>
        </label>
    );
}
