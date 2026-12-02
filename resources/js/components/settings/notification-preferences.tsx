import { NotificationPreferenceRow } from '@/components/settings/notification-preference-row';
import { useNetworkTerms } from '@/hooks/use-network-terms';
import type { NetworkTerms, NotificationPreferences } from '@/types';

export type NotificationPreference = keyof NotificationPreferences;

export const PREFERENCES_WITHOUT_DELEGATES: NotificationPreference[] = [
    'notify_active_set_changes',
];

type NotificationPreferencesListProperties = {
    preferences: NotificationPreferences;
    isAvailable: boolean;
    onToggle: (preference: NotificationPreference) => void;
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

export function NotificationPreferencesList({
    preferences,
    isAvailable,
    onToggle,
}: NotificationPreferencesListProperties) {
    const terms = useNetworkTerms();

    return (
        <div className="flex flex-col">
            <NotificationPreferenceRow
                id="notify_mandatory_releases"
                title="Network Upgrade"
                description="A new release that changes consensus or milestone behaviour."
                isEnabled
                isLocked
            />
            {optionalNotifications(terms).map(
                ({ preference, title, description }) => (
                    <NotificationPreferenceRow
                        key={preference}
                        id={preference}
                        title={title}
                        description={description}
                        isEnabled={preferences[preference]}
                        isDisabled={
                            !isAvailable &&
                            !PREFERENCES_WITHOUT_DELEGATES.includes(preference)
                        }
                        onToggle={() => onToggle(preference)}
                    />
                ),
            )}
        </div>
    );
}
