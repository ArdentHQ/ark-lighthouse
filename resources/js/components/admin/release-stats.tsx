import type { ReactNode } from 'react';
import { cn, formatNumber, formatPercentage } from '@/lib/utils';
import type { NextActivation, ReleaseStats as ReleaseStatsData } from '@/types';

type ReleaseStatsProperties = {
    stats: ReleaseStatsData;
};

type ReleaseStatProperties = {
    label: ReactNode;
    value: ReactNode;
    footer: ReactNode;
};

type EmptyReleaseStatProperties = {
    label: string;
};

type ReleaseStatValueProperties = {
    value: string;
    suffix?: string;
};

type ReleaseStatDividerProperties = {
    className?: string;
};

type LatestReleaseStatProperties = {
    latestVersion: string | null;
    activeCount: number;
};

type AdoptionStatProperties = LatestReleaseStatProperties & {
    upgraded: number;
};

type NotUpgradedStatProperties = LatestReleaseStatProperties & {
    notUpgraded: number;
};

type NextActivationStatProperties = {
    nextActivation: NextActivation | null;
};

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
    return formatPercentage(Math.min(upgraded / activeCount, 1)).slice(0, -1);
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
                <span className="relative -top-[0.5em] text-[0.56em] text-gray-700">
                    {suffix}
                </span>
            )}
        </>
    );
}

function ReleaseStat({ label, value, footer }: ReleaseStatProperties) {
    return (
        <div className="flex flex-col bg-white">
            <dt className="px-4 pt-3 text-xs leading-4 font-medium text-gray-700 sm:px-6 sm:text-sm sm:leading-5 sm:font-semibold">
                {label}
            </dt>
            <dd className="flex-1 px-4 pt-1 pb-2 text-lg leading-7.5 font-semibold whitespace-nowrap text-gray-900 sm:px-6 md:text-2xl md:leading-9">
                {value}
            </dd>
            <dd className="bg-gray-100 px-4 py-1.5 text-xs leading-4 font-medium text-gray-700 sm:px-6 sm:text-sm sm:leading-5 sm:font-semibold">
                {footer}
            </dd>
        </div>
    );
}

function EmptyReleaseStat({ label }: EmptyReleaseStatProperties) {
    return (
        <ReleaseStat
            label={label}
            value="-"
            footer={<span className="text-gray-500">N/A</span>}
        />
    );
}

function AdoptionStat({
    latestVersion,
    activeCount,
    upgraded,
}: AdoptionStatProperties) {
    if (latestVersion === null || activeCount === 0) {
        return <EmptyReleaseStat label="Latest release adoption" />;
    }

    return (
        <ReleaseStat
            label="Latest release adoption"
            value={
                <ReleaseStatValue
                    value={adoptionPercentage(upgraded, activeCount)}
                    suffix="%"
                />
            }
            footer={
                <span className="flex items-center gap-2">
                    Core {latestVersion}
                    <ReleaseStatDivider />
                    {formatNumber(upgraded)} of {formatNumber(activeCount)}
                </span>
            }
        />
    );
}

function NotUpgradedStat({
    latestVersion,
    activeCount,
    notUpgraded,
}: NotUpgradedStatProperties) {
    if (latestVersion === null || activeCount === 0) {
        return <EmptyReleaseStat label="Not yet upgraded" />;
    }

    return (
        <ReleaseStat
            label="Not yet upgraded"
            value={formatNumber(notUpgraded)}
            footer={`active delegates on ${latestVersion}`}
        />
    );
}

function NextActivationStat({ nextActivation }: NextActivationStatProperties) {
    if (nextActivation === null) {
        return <EmptyReleaseStat label="Next activation" />;
    }

    return (
        <ReleaseStat
            label={
                <span className="flex items-center gap-2">
                    Next activation
                    <ReleaseStatDivider className="hidden sm:block xl:hidden" />
                    <span className="hidden sm:inline xl:hidden">UTC</span>
                </span>
            }
            value={
                <>
                    {formatActivationDate(nextActivation.activatesAt)}
                    <span className="sm:hidden xl:inline"> UTC</span>
                </>
            }
            footer={`block ${formatNumber(nextActivation.height)}`}
        />
    );
}

export function ReleaseStats({ stats }: ReleaseStatsProperties) {
    const {
        latestVersion,
        activeCount,
        upgraded,
        notUpgraded,
        claimed,
        nextActivation,
    } = stats;

    return (
        <dl className="grid gap-px overflow-hidden rounded-lg border border-gray-300 bg-gray-300 sm:grid-cols-2 sm:rounded-xl md-lg:grid-cols-4">
            <AdoptionStat
                latestVersion={latestVersion}
                activeCount={activeCount}
                upgraded={upgraded}
            />
            <NextActivationStat nextActivation={nextActivation} />
            <NotUpgradedStat
                latestVersion={latestVersion}
                activeCount={activeCount}
                notUpgraded={notUpgraded}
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
