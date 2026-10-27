import type { ReactNode } from 'react';
import { formatNumber, formatPercentage } from '@/lib/utils';
import type { NetworkStats as NetworkStatsData } from '@/types';

type NetworkStatsProperties = {
    stats: NetworkStatsData;
};

type NetworkStatProperties = {
    label: string;
    value: ReactNode;
    footer: ReactNode;
};

type PeersOnLatestVersionStatProperties = {
    peers: number;
    peersOnLatestVersion: number;
    latestVersion: string;
};

function NetworkStat({ label, value, footer }: NetworkStatProperties) {
    return (
        <div className="flex flex-col bg-white">
            <dt className="px-4 pt-3 text-xs leading-4 font-medium text-gray-700 md:px-6 md:text-sm md:leading-5 md:font-semibold">
                {label}
            </dt>
            <dd className="flex flex-1 items-center gap-1.5 px-4 pt-1 pb-2 text-lg leading-7.5 font-semibold whitespace-nowrap text-gray-900 md:px-6 md:text-2xl md:leading-9">
                {value}
            </dd>
            <dd className="bg-gray-100 px-4 py-1.5 text-xs leading-4 font-medium text-gray-700 md:px-6 md:text-sm md:leading-5 md:font-semibold">
                {footer}
            </dd>
        </div>
    );
}

function PeersOnLatestVersionStat({
    peers,
    peersOnLatestVersion,
    latestVersion,
}: PeersOnLatestVersionStatProperties) {
    const label = 'Peers on latest version';

    if (peers === 0) {
        return (
            <NetworkStat
                label={label}
                value="-"
                footer={<span className="text-gray-500">N/A</span>}
            />
        );
    }

    return (
        <NetworkStat
            label={label}
            value={
                <>
                    <span>
                        {formatPercentage(peersOnLatestVersion / peers).slice(
                            0,
                            -1,
                        )}
                        <span className="relative -top-[0.5em] text-[0.645em] leading-none text-gray-700">
                            %
                        </span>
                    </span>
                    <span className="rounded border border-green-100 bg-green-50 px-1.5 py-0.5 text-xs leading-4 font-semibold text-green-600">
                        Core {latestVersion}
                    </span>
                </>
            }
            footer={`${formatNumber(peersOnLatestVersion)} of ${formatNumber(peers)} peers`}
        />
    );
}

export function NetworkStats({ stats }: NetworkStatsProperties) {
    const {
        activeTotal,
        claimedActive,
        peers,
        peersOnLatestVersion,
        latestVersion,
    } = stats;

    return (
        <dl className="grid gap-px overflow-hidden rounded-md border border-gray-300 bg-gray-300 sm:grid-cols-3 sm:rounded-xl">
            <NetworkStat
                label="Claimed active delegates"
                value={`${formatNumber(claimedActive)} of ${formatNumber(activeTotal)}`}
                footer="in the active set"
            />
            <NetworkStat
                label="Network peers"
                value={peers === 0 ? '-' : formatNumber(peers)}
                footer={
                    peers === 0 ? (
                        <span className="text-gray-500">N/A</span>
                    ) : (
                        'reachable nodes'
                    )
                }
            />
            <PeersOnLatestVersionStat
                peers={peers}
                peersOnLatestVersion={peersOnLatestVersion}
                latestVersion={latestVersion}
            />
        </dl>
    );
}
