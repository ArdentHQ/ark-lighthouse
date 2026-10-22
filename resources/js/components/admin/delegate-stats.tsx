import type { DelegateStats as DelegateStatsData } from '@/types';

type DelegateStatsProperties = {
    stats: DelegateStatsData;
};

type DelegateStatProperties = {
    label: string;
    value: number;
    badge?: string;
};

const numberFormatter = new Intl.NumberFormat('en-US');

const percentageFormatter = new Intl.NumberFormat('en-US', {
    style: 'percent',
    maximumFractionDigits: 1,
});

function shareOfTotal(count: number, total: number): string {
    const share = total === 0 ? 0 : count / total;

    return `${percentageFormatter.format(share)} of total`;
}

function DelegateStat({ label, value, badge }: DelegateStatProperties) {
    return (
        <div className="flex flex-col gap-1 bg-white px-6 py-3 font-semibold">
            <dt className="text-sm leading-5 text-gray-700">{label}</dt>
            <dd className="flex items-center gap-1.5">
                <span className="text-2xl leading-9 text-gray-900">
                    {numberFormatter.format(value)}
                </span>
                {badge && (
                    <span className="rounded border border-gray-300 bg-gray-100 px-1.5 py-0.5 text-xs leading-4 whitespace-nowrap text-gray-700">
                        {badge}
                    </span>
                )}
            </dd>
        </div>
    );
}

export function DelegateStats({ stats }: DelegateStatsProperties) {
    return (
        <dl className="grid gap-px overflow-hidden rounded-xl border border-gray-300 bg-gray-300 sm:grid-cols-2 lg:grid-cols-4">
            <DelegateStat label="Total delegates" value={stats.total} />
            <DelegateStat
                label="Claimed delegates"
                value={stats.claimed}
                badge={shareOfTotal(stats.claimed, stats.total)}
            />
            <DelegateStat
                label="Pending confirmation"
                value={stats.pendingConfirmation}
                badge="Need attention"
            />
            <DelegateStat
                label="Unclaimed delegates"
                value={stats.unclaimed}
                badge={shareOfTotal(stats.unclaimed, stats.total)}
            />
        </dl>
    );
}
