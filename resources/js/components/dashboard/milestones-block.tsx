import { useState } from 'react';
import FlagPlainIcon from '@/../images/icons/flag-plain.svg?react';
import { Divider } from '@/components/divider';
import {
    formatActivationDate,
    formatCalendarDate,
    formatMilestoneCountdown,
    isWithinMilestoneWeek,
} from '@/lib/dates';
import { cn } from '@/lib/utils';
import type { DashboardMilestone } from '@/types';

type MilestonesBlockProperties = {
    milestones: DashboardMilestone[];
};

type MilestoneProperties = {
    milestone: DashboardMilestone;
    renderedAt: number;
};

type MilestoneVersionBadgeProperties = {
    version: string;
    className?: string;
};

type MilestoneTiming = {
    date: string;
    countdown: string | null;
};

function milestoneTiming(
    milestone: DashboardMilestone,
    renderedAt: number,
): MilestoneTiming | null {
    if (milestone.activatesAt === null) {
        return null;
    }

    if (milestone.isReached) {
        return {
            date: formatCalendarDate(milestone.activatesAt),
            countdown: null,
        };
    }

    return {
        date: isWithinMilestoneWeek(milestone.activatesAt, renderedAt)
            ? `${formatActivationDate(milestone.activatesAt)} UTC`
            : formatCalendarDate(milestone.activatesAt),
        countdown: formatMilestoneCountdown(milestone.activatesAt, renderedAt),
    };
}

function formatHeight(height: number): string {
    return height.toLocaleString('en-US');
}

function MilestoneVersionBadge({
    version,
    className,
}: MilestoneVersionBadgeProperties) {
    return (
        <span
            className={cn(
                'inline-flex min-w-15.5 shrink-0 justify-center self-start rounded border border-blue-200 bg-blue-100 px-2 py-0.5 font-semibold text-blue-900',
                className,
            )}
        >
            {version}
        </span>
    );
}

function MilestoneTimelineItem({ milestone, renderedAt }: MilestoneProperties) {
    const timing = milestoneTiming(milestone, renderedAt);
    const description =
        milestone.isReached && timing !== null
            ? `Active ${timing.date}`
            : milestone.summary;

    return (
        <li className="group/milestone relative flex gap-3 pl-5">
            <span
                aria-hidden="true"
                className="absolute top-0 left-px h-3.25 w-2.25 rounded-bl border-b border-l border-blue-200"
            />
            <span
                aria-hidden="true"
                className="absolute top-3.25 -bottom-2 left-px border-l border-blue-200 group-last/milestone:hidden"
            />
            <MilestoneVersionBadge
                version={milestone.version}
                className="text-sm leading-5"
            />
            <div className="flex min-w-0 flex-1 flex-col gap-0.5 pt-1 @3xl:flex-row @3xl:items-end @3xl:justify-between @3xl:gap-2">
                <div className="flex min-w-0 flex-col gap-0.5">
                    <h3 className="truncate text-sm leading-5 font-semibold text-gray-900">
                        {milestone.title}
                    </h3>
                    {description !== '' && (
                        <p className="hidden max-w-75 truncate text-sm leading-5 text-gray-700 @3xl:block">
                            {description}
                        </p>
                    )}
                </div>
                <p className="flex shrink-0 flex-wrap items-center gap-2 text-sm leading-5 font-medium text-gray-700">
                    Height {formatHeight(milestone.height)}
                    {timing !== null && (
                        <>
                            <Divider />
                            <span className="flex items-center gap-2">
                                {timing.date}
                                {timing.countdown !== null && (
                                    <span className="rounded border border-gray-300 bg-gray-100 px-1.5 py-0.5 text-xs leading-4 font-semibold">
                                        {timing.countdown}
                                    </span>
                                )}
                            </span>
                        </>
                    )}
                </p>
            </div>
        </li>
    );
}

function MilestoneCard({ milestone, renderedAt }: MilestoneProperties) {
    const timing = milestoneTiming(milestone, renderedAt);

    return (
        <li className="flex flex-col gap-1 rounded-lg border border-gray-300 px-4 py-3">
            <MilestoneVersionBadge
                version={milestone.version}
                className="text-xs leading-4"
            />
            <div className="flex flex-col gap-2">
                <h3 className="text-sm leading-5 font-semibold text-gray-900">
                    {milestone.title}
                </h3>
                <dl className="flex flex-col gap-2 text-xs leading-4 font-medium text-gray-700">
                    {timing !== null && (
                        <div className="flex justify-between gap-3 dashed-border-top pt-2">
                            <dt className="whitespace-nowrap">
                                {milestone.isReached
                                    ? 'Activated'
                                    : 'Activates in'}
                            </dt>
                            <dd className="flex items-center gap-1.5 whitespace-nowrap">
                                {timing.date}
                                {timing.countdown !== null && (
                                    <>
                                        <Divider />
                                        {timing.countdown}
                                    </>
                                )}
                            </dd>
                        </div>
                    )}
                    <div className="flex justify-between gap-3 dashed-border-top pt-2">
                        <dt>Height</dt>
                        <dd>{formatHeight(milestone.height)}</dd>
                    </div>
                </dl>
            </div>
        </li>
    );
}

function MilestonesEmptyState() {
    return (
        <div className="relative flex flex-col gap-0.5 rounded-lg border border-gray-300 px-4 py-3 sm:rounded-t-none sm:rounded-b-lg sm:border-t-0 sm:pt-4 sm:pr-4 sm:pb-4 sm:pl-9">
            <span
                aria-hidden="true"
                className="absolute top-3 left-4.25 hidden h-3.25 w-2.25 rounded-bl border-b border-l border-blue-200 sm:block"
            />
            <p className="text-sm leading-5 font-semibold text-gray-900">
                No upcoming milestones
            </p>
            <p className="text-sm leading-5 text-gray-700">
                When a network upgrade is scheduled, its activation height and
                estimated time will show here.
            </p>
        </div>
    );
}

export function MilestonesBlock({ milestones }: MilestonesBlockProperties) {
    const [renderedAt] = useState(() => Date.now());
    const isEmpty = milestones.length === 0;

    return (
        <section
            aria-labelledby="milestones-heading"
            className="@container flex flex-col gap-3 sm:gap-0 sm:rounded-xl sm:border sm:border-gray-300 sm:bg-white sm:p-2"
        >
            <h2
                id="milestones-heading"
                className="flex items-center gap-2 text-base leading-6 font-semibold text-gray-900 max-sm:sr-only sm:rounded-t-lg sm:border sm:border-gray-300 sm:px-4 sm:py-2 md:text-lg md:leading-7.5"
            >
                <span className="flex size-4 items-center justify-center md:size-5">
                    <FlagPlainIcon
                        aria-hidden="true"
                        className={cn(
                            'w-full',
                            isEmpty
                                ? 'text-gray-500 [&_[fill-rule]]:fill-gray-300'
                                : 'text-blue-600',
                        )}
                    />
                </span>
                Milestones
            </h2>

            {isEmpty ? (
                <MilestonesEmptyState />
            ) : (
                <>
                    <ol className="flex flex-col gap-3 sm:hidden">
                        {milestones.map((milestone) => (
                            <MilestoneCard
                                key={milestone.height}
                                milestone={milestone}
                                renderedAt={renderedAt}
                            />
                        ))}
                    </ol>

                    <ol className="hidden flex-col gap-2 rounded-b-lg border-x border-b border-gray-300 px-4 pt-3 pb-4 sm:flex">
                        {milestones.map((milestone) => (
                            <MilestoneTimelineItem
                                key={milestone.height}
                                milestone={milestone}
                                renderedAt={renderedAt}
                            />
                        ))}
                    </ol>
                </>
            )}
        </section>
    );
}
