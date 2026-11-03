import type { ComponentType, SVGProps } from 'react';
import BoxIcon from '@/../images/icons/box.svg?react';
import CheckIcon from '@/../images/icons/check-large.svg?react';
import FlagCheckIcon from '@/../images/icons/flag-check.svg?react';
import MilestoneFlagIcon from '@/../images/icons/milestone-flag.svg?react';
import UserLogoutIcon from '@/../images/icons/user-logout.svg?react';
import WarningIcon from '@/../images/icons/warning-large.svg?react';
import WrenchIcon from '@/../images/icons/wrench-large.svg?react';
import { cn } from '@/lib/utils';
import type { NotificationKind } from '@/types';

type NotificationKindIconProperties = {
    kind: NotificationKind;
};

type KindAppearance = {
    icon: ComponentType<SVGProps<SVGSVGElement>>;
    className: string;
};

const releaseAppearance: KindAppearance = {
    icon: WrenchIcon,
    className: 'bg-blue-100 text-blue-600',
};

const milestoneAppearance: KindAppearance = {
    icon: MilestoneFlagIcon,
    className: 'bg-gray-200 text-gray-700',
};

const missedBlockAppearance: KindAppearance = {
    icon: WarningIcon,
    className: 'bg-red-100 text-red-500',
};

const KIND_APPEARANCES: Record<NotificationKind, KindAppearance> = {
    network_upgrade: releaseAppearance,
    regular_release: {
        icon: BoxIcon,
        className: 'bg-blue-300 text-blue-800',
    },
    milestone_scheduled: milestoneAppearance,
    milestone_time_updated: milestoneAppearance,
    milestone_in_24_hours: milestoneAppearance,
    milestone_activated: milestoneAppearance,
    upgrade_threshold_reached: {
        icon: FlagCheckIcon,
        className: 'bg-green-100 text-green-700',
    },
    missed_block: missedBlockAppearance,
    missed_blocks: missedBlockAppearance,
    forging_resumed: {
        icon: CheckIcon,
        className: 'bg-green-100 text-green-700',
    },
    delegate_left_active_set: {
        icon: UserLogoutIcon,
        className: 'bg-gray-200 text-gray-700',
    },
};

export function NotificationKindIcon({ kind }: NotificationKindIconProperties) {
    const { icon: Icon, className } = KIND_APPEARANCES[kind];

    return (
        <span
            className={cn(
                'flex size-7 shrink-0 items-center justify-center rounded-lg',
                className,
            )}
        >
            <Icon aria-hidden="true" className="size-4" />
        </span>
    );
}
