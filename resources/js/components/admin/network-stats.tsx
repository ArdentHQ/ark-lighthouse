import type { ReactNode } from 'react';
import { Stat } from '@/components/stat';
import { StatEmpty } from '@/components/stat-empty';
import { StatList } from '@/components/stat-list';
import { StatValue } from '@/components/stat-value';
import { ValueSkeleton } from '@/components/value-skeleton';
import { useNetworkTerms } from '@/hooks/use-network-terms';
import { formatNumber, formatPercentage } from '@/lib/utils';
import type { NetworkStats as NetworkStatsData } from '@/types';

type NetworkStatsProperties = {
    stats?: NetworkStatsData;
};

type NetworkStatProperties = {
    label: string;
    value: ReactNode;
    footer: ReactNode;
};

type NetworkPeersStatProperties = {
    peers: number;
};

type PeersOnLatestVersionStatProperties = {
    peers: number;
    peersOnLatestVersion: number;
    latestVersion: string;
};

function NetworkStat({ label, value, footer }: NetworkStatProperties) {
    return (
        <Stat label={label} value={value} footer={footer} expandsFrom="md" />
    );
}

function NetworkPeersStat({ peers }: NetworkPeersStatProperties) {
    if (peers === 0) {
        return <StatEmpty label="Network peers" expandsFrom="md" />;
    }

    return (
        <NetworkStat
            label="Network peers"
            value={formatNumber(peers)}
            footer="reachable nodes"
        />
    );
}

function PeersOnLatestVersionStat({
    peers,
    peersOnLatestVersion,
    latestVersion,
}: PeersOnLatestVersionStatProperties) {
    const terms = useNetworkTerms();

    if (peers === 0) {
        return <StatEmpty label="Peers on latest version" expandsFrom="md" />;
    }

    return (
        <NetworkStat
            label="Peers on latest version"
            value={
                <span className="flex items-center gap-1.5">
                    <StatValue
                        value={formatPercentage(
                            peersOnLatestVersion / peers,
                        ).slice(0, -1)}
                        suffix="%"
                    />
                    <span className="rounded border border-green-100 bg-green-50 px-1.5 py-0.5 text-xs leading-4 font-semibold text-green-600 dark:border-green-500 dark:bg-green-900 dark:text-green-500">
                        {terms.software} {latestVersion}
                    </span>
                </span>
            }
            footer={`${formatNumber(peersOnLatestVersion)} of ${formatNumber(peers)} peers`}
        />
    );
}

function NetworkStatsLoading() {
    const terms = useNetworkTerms();
    const value = <ValueSkeleton className="h-6 w-12" />;

    return (
        <StatList aria-busy className="sm:grid-cols-3">
            <NetworkStat
                label={`Claimed active ${terms.plural}`}
                value={value}
                footer="in the active set"
            />
            <NetworkStat
                label="Network peers"
                value={value}
                footer="reachable nodes"
            />
            <NetworkStat
                label="Peers on latest version"
                value={value}
                footer={<ValueSkeleton className="h-3 w-20" />}
            />
        </StatList>
    );
}

export function NetworkStats({ stats }: NetworkStatsProperties) {
    const terms = useNetworkTerms();

    if (stats === undefined) {
        return <NetworkStatsLoading />;
    }

    const {
        activeTotal,
        claimedActive,
        peers,
        peersOnLatestVersion,
        latestVersion,
    } = stats;

    return (
        <StatList className="sm:grid-cols-3">
            <NetworkStat
                label={`Claimed active ${terms.plural}`}
                value={`${formatNumber(claimedActive)} of ${formatNumber(activeTotal)}`}
                footer="in the active set"
            />
            <NetworkPeersStat peers={peers} />
            <PeersOnLatestVersionStat
                peers={peers}
                peersOnLatestVersion={peersOnLatestVersion}
                latestVersion={latestVersion}
            />
        </StatList>
    );
}
