import type { ReactNode } from 'react';
import { cn, formatNumber } from '@/lib/utils';
import type { NextActivation, ReleaseStats as ReleaseStatsData } from '@/types';

type ReleaseStatsProperties = {
    stats: ReleaseStatsData;
};

type ReleaseStatProperties = {
    label: ReactNode;
    value: ReactNode;
    footer: ReactNode;
};

type ReleaseStatValueProperties = {
    value: string;
    suffix?: string;
};

type ReleaseStatDividerProperties = {
    className?: string;
};

type NextActivationStatProperties = {
    nextActivation: NextActivation | null;
};

const notAvailable = 'N/A';

const activationDateFormatter = new Intl.DateTimeFormat('en-GB', {
    day: 'numeric',
    month: 'short',
    hour: '2-digit',
    minute: '2-digit',
    hourCycle: 'h23',
    timeZone: 'UTC',
});

function formatActivationDate(activatesAt: string): string {
    const parts = Object.fromEntries(
        activationDateFormatter
            .formatToParts(new Date(activatesAt))
            .map((part) => [part.type, part.value]),
    );

    return `${parts.day} ${parts.month}, ${parts.hour}:${parts.minute}`;
}

function adoptionPercentage(upgraded: number, activeCount: number): string {
    const percentage = activeCount === 0 ? 0 : (upgraded / activeCount) * 100;

    return formatNumber(Math.round(percentage * 10) / 10);
}

function ReleaseStatDivider({ className }: ReleaseStatDividerProperties) {
    return (
        <span
            aria-hidden="true"
            className={cn('h-3 w-px bg-gray-300', className)}
        />
    );
}

function ReleaseStatValue({ value, suffix }: ReleaseStatValueProperties) {
    return (
        <>
            {value}
            {suffix && (
                <span className="text-[11.6px] text-gray-700 md:text-[15.5px]">
                    {suffix}
                </span>
            )}
        </>
    );
}

function ReleaseStat({ label, value, footer }: ReleaseStatProperties) {
    return (
        <div className="flex flex-col bg-white">
            <dt className="px-6 pt-3 text-sm leading-5 font-semibold text-gray-700">
                {label}
            </dt>
            <dd className="flex-1 px-6 pt-1 pb-2 text-lg leading-7.5 font-semibold whitespace-nowrap text-gray-900 md:text-2xl md:leading-9">
                {value}
            </dd>
            <dd className="bg-gray-100 px-6 py-1.5 text-sm leading-5 font-semibold text-gray-700">
                {footer}
            </dd>
        </div>
    );
}

function NextActivationStat({ nextActivation }: NextActivationStatProperties) {
    if (nextActivation === null) {
        return (
            <ReleaseStat
                label="Next activation"
                value={notAvailable}
                footer="No upcoming milestone"
            />
        );
    }

    return (
        <ReleaseStat
            label={
                <span className="flex items-center gap-2">
                    Next activation
                    <ReleaseStatDivider className="xl:hidden" />
                    <span className="xl:hidden">UTC</span>
                </span>
            }
            value={
                <>
                    {formatActivationDate(nextActivation.activatesAt)}
                    <span className="hidden xl:inline"> UTC</span>
                </>
            }
            footer={`block ${formatNumber(nextActivation.height)}`}
        />
    );
}

export function ReleaseStats({ stats }: ReleaseStatsProperties) {
    const { latestVersion, activeCount, upgraded, notUpgraded, claimed } =
        stats;

    return (
        <dl className="grid gap-px overflow-hidden rounded-lg border border-gray-300 bg-gray-300 sm:grid-cols-2 sm:rounded-xl md-lg:grid-cols-4">
            <ReleaseStat
                label="Latest release adoption"
                value={
                    latestVersion === null ? (
                        notAvailable
                    ) : (
                        <ReleaseStatValue
                            value={adoptionPercentage(upgraded, activeCount)}
                            suffix="%"
                        />
                    )
                }
                footer={
                    latestVersion === null ? (
                        'No releases yet'
                    ) : (
                        <span className="flex items-center gap-2">
                            Core {latestVersion}
                            <ReleaseStatDivider />
                            {formatNumber(upgraded)} of{' '}
                            {formatNumber(activeCount)}
                        </span>
                    )
                }
            />
            <NextActivationStat nextActivation={stats.nextActivation} />
            <ReleaseStat
                label="Not yet upgraded"
                value={
                    latestVersion === null
                        ? notAvailable
                        : formatNumber(notUpgraded)
                }
                footer={
                    latestVersion === null
                        ? 'active delegates'
                        : `active delegates on ${latestVersion}`
                }
            />
            <ReleaseStat
                label="Claimed delegates"
                value={
                    <ReleaseStatValue
                        value={formatNumber(claimed)}
                        suffix={` / ${formatNumber(activeCount)}`}
                    />
                }
                footer="in the active set"
            />
        </dl>
    );
}
