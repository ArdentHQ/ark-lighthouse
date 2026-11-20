import type { ComponentType, SVGProps } from 'react';
import BoxIcon from '@/../images/icons/box.svg?react';
import CheckIcon from '@/../images/icons/check-large.svg?react';
import FlagCheckIcon from '@/../images/icons/flag-check.svg?react';
import MilestoneFlagIcon from '@/../images/icons/milestone-flag.svg?react';
import UserLoginIcon from '@/../images/icons/user-login.svg?react';
import UserLogoutIcon from '@/../images/icons/user-logout.svg?react';
import WarningIcon from '@/../images/icons/warning-large.svg?react';
import WrenchIcon from '@/../images/icons/wrench-large.svg?react';
import { cn } from '@/lib/utils';
import type { NotificationKind } from '@/types';

type NotificationKindIconProperties = {
    kind: NotificationKind;
    /** Shows only the coloured icon, without the tinted square, to sit next to text. */
    isInline?: boolean;
    className?: string;
};

type KindAppearance = {
    icon: ComponentType<SVGProps<SVGSVGElement>>;
    background: string;
    color: string;
};

const releaseAppearance: KindAppearance = {
    icon: WrenchIcon,
    background: 'bg-blue-100 dark:bg-dark-blue-800',
    color: 'text-blue-600 dark:text-dark-blue-400',
};

const milestoneAppearance: KindAppearance = {
    icon: MilestoneFlagIcon,
    background: 'bg-gray-200 dark:bg-dark-700',
    color: 'text-gray-700 dark:text-dark-200',
};

const missedBlockAppearance: KindAppearance = {
    icon: WarningIcon,
    background: 'bg-red-100 dark:bg-red-800',
    color: 'text-red-500 dark:text-red-400',
};

const KIND_APPEARANCES: Record<NotificationKind, KindAppearance> = {
    network_upgrade: releaseAppearance,
    regular_release: {
        icon: BoxIcon,
        background: 'bg-blue-300 dark:bg-dark-blue-600',
        color: 'text-blue-800 dark:text-dark-blue-200',
    },
    milestone_scheduled: milestoneAppearance,
    milestone_time_updated: milestoneAppearance,
    milestone_in_24_hours: milestoneAppearance,
    milestone_activated: milestoneAppearance,
    upgrade_threshold_reached: {
        icon: FlagCheckIcon,
        background: 'bg-green-100 dark:bg-green-900',
        color: 'text-green-700 dark:text-green-500',
    },
    missed_block: missedBlockAppearance,
    missed_blocks: missedBlockAppearance,
    forging_resumed: {
        icon: CheckIcon,
        background: 'bg-green-100 dark:bg-green-900',
        color: 'text-green-700 dark:text-green-500',
    },
    delegate_joined_active_set: {
        icon: UserLoginIcon,
        background: 'bg-green-100 dark:bg-green-900',
        color: 'text-green-700 dark:text-green-500',
    },
    delegate_left_active_set: {
        icon: UserLogoutIcon,
        background: 'bg-gray-200 dark:bg-dark-700',
        color: 'text-gray-700 dark:text-dark-200',
    },
};

export function NotificationKindIcon({
    kind,
    isInline = false,
    className,
}: NotificationKindIconProperties) {
    const { icon: Icon, background, color } = KIND_APPEARANCES[kind];

    if (isInline) {
        return (
            <span
                className={cn(
                    'flex size-6 shrink-0 items-center justify-center',
                    color,
                    className,
                )}
            >
                <Icon aria-hidden="true" className="size-4" />
            </span>
        );
    }

    return (
        <span
            className={cn(
                'flex size-7 shrink-0 items-center justify-center rounded-lg',
                background,
                color,
                className,
            )}
        >
            <Icon aria-hidden="true" className="size-4" />
        </span>
    );
}
