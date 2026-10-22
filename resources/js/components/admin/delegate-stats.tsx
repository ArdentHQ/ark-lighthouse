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
        <div className="flex flex-col gap-0.5 bg-white px-6 py-3 sm:gap-1">
            <dt className="text-xs leading-4 font-medium text-gray-700 sm:text-sm sm:leading-5 sm:font-semibold">
                {label}
            </dt>
            <dd className="flex items-center gap-1.5 font-semibold">
                <span className="text-lg leading-7.5 text-gray-900 md:text-2xl md:leading-9">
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
        <dl className="grid gap-px overflow-hidden rounded-lg border border-gray-300 bg-gray-300 sm:grid-cols-2 sm:rounded-xl md-lg:grid-cols-4">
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
