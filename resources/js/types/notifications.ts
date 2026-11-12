export type NotificationKind =
    | 'network_upgrade'
    | 'regular_release'
    | 'milestone_scheduled'
    | 'milestone_time_updated'
    | 'milestone_in_24_hours'
    | 'milestone_activated'
    | 'upgrade_threshold_reached'
    | 'missed_block'
    | 'missed_blocks'
    | 'forging_resumed'
    | 'delegate_joined_active_set'
    | 'delegate_left_active_set';

export type CenterNotification = {
    id: string;
    kind: NotificationKind;
    title: string;
    message: string;
    is_read: boolean;
    created_at: string;
};
