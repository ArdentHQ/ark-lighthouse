import { Stat } from '@/components/stat';
import { StatEmpty } from '@/components/stat-empty';
import { StatList } from '@/components/stat-list';
import { StatValue } from '@/components/stat-value';
import { useNetworkTerms } from '@/hooks/use-network-terms';
import { formatActivationDate } from '@/lib/dates';
import { cn, formatNumber, formatPercentage } from '@/lib/utils';
import type {
    MilestoneActivation,
    ReleaseStats as ReleaseStatsData,
} from '@/types';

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
    nextActivation: MilestoneActivation | null;
};

const statFooterClassName = 'dark:bg-dark-800';

function adoptionPercentage(upgraded: number, activeCount: number): string {
    return formatPercentage(Math.min(upgraded / activeCount, 1)).slice(0, -1);
}

function ReleaseStatDivider({ className }: ReleaseStatDividerProperties) {
    return (
        <span
            aria-hidden="true"
            className={cn('h-3 w-px bg-gray-300 dark:bg-dark-700', className)}
        />
    );
}

function AdoptionStat({
    latestVersion,
    activeCount,
    upgraded,
}: AdoptionStatProperties) {
    const terms = useNetworkTerms();

    if (latestVersion === null || activeCount === 0) {
        return (
            <StatEmpty
                label="Latest release adoption"
                footerClassName={statFooterClassName}
            />
        );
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
            footerClassName={statFooterClassName}
            footer={
                <span className="flex items-center gap-2">
                    {terms.software} {latestVersion}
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
    const terms = useNetworkTerms();

    if (latestVersion === null || activeCount === 0) {
        return (
            <StatEmpty
                label="Not yet upgraded"
                footerClassName={statFooterClassName}
            />
        );
    }

    return (
        <Stat
            label="Not yet upgraded"
            value={formatNumber(notUpgraded)}
            footerClassName={statFooterClassName}
            footer={`active ${terms.plural} on ${latestVersion}`}
        />
    );
}

function NextActivationStat({ nextActivation }: NextActivationStatProperties) {
    if (nextActivation === null) {
        return (
            <StatEmpty
                label="Next activation"
                footerClassName={statFooterClassName}
            />
        );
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
            footerClassName={statFooterClassName}
            footer={`block ${formatNumber(nextActivation.height)}`}
        />
    );
}

export function ReleaseStats({ stats }: ReleaseStatsProperties) {
    const terms = useNetworkTerms();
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
                label={`Claimed ${terms.plural}`}
                value={
                    <StatValue
                        value={formatNumber(claimed)}
                        suffix={` / ${formatNumber(activeCount)}`}
                    />
                }
                footerClassName={statFooterClassName}
                footer="in the active set"
            />
        </StatList>
    );
}
