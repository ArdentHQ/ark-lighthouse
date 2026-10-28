import { Stat } from '@/components/stat';
import { StatEmpty } from '@/components/stat-empty';
import { StatList } from '@/components/stat-list';
import { StatValue } from '@/components/stat-value';
import { cn, formatNumber, formatPercentage } from '@/lib/utils';
import type { NextActivation, ReleaseStats as ReleaseStatsData } from '@/types';

type ReleaseStatsProperties = {
    stats: ReleaseStatsData;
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

function AdoptionStat({
    latestVersion,
    activeCount,
    upgraded,
}: AdoptionStatProperties) {
    if (latestVersion === null || activeCount === 0) {
        return <StatEmpty label="Latest release adoption" />;
    }

    return (
        <Stat
            label="Latest release adoption"
            value={
                <StatValue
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
        return <StatEmpty label="Not yet upgraded" />;
    }

    return (
        <Stat
            label="Not yet upgraded"
            value={formatNumber(notUpgraded)}
            footer={`active delegates on ${latestVersion}`}
        />
    );
}

function NextActivationStat({ nextActivation }: NextActivationStatProperties) {
    if (nextActivation === null) {
        return <StatEmpty label="Next activation" />;
    }

    return (
        <Stat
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
        <StatList className="sm:grid-cols-2 md-lg:grid-cols-4">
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
            <Stat
                label="Claimed delegates"
                value={
                    <StatValue
                        value={formatNumber(claimed)}
                        suffix={` / ${formatNumber(activeCount)}`}
                    />
                }
                footer="in the active set"
            />
        </StatList>
    );
}
