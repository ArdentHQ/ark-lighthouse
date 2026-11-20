import { useNetworkTerms } from '@/hooks/use-network-terms';
import { formatNumber, formatPercentage } from '@/lib/utils';
import type { DelegateStats as DelegateStatsData } from '@/types';

type DelegateStatsProperties = {
    stats: DelegateStatsData;
};

type DelegateStatProperties = {
    label: string;
    value: number;
    badge?: string;
};

function shareOfTotal(count: number, total: number): string {
    const share = total === 0 ? 0 : count / total;

    return `${formatPercentage(share)} of total`;
}

function DelegateStat({ label, value, badge }: DelegateStatProperties) {
    return (
        <div className="flex flex-col gap-0.5 bg-white px-6 py-3 sm:gap-1 dark:bg-dark-900">
            <dt className="text-xs leading-4 font-medium text-gray-700 sm:text-sm sm:leading-5 sm:font-semibold dark:text-dark-200">
                {label}
            </dt>
            <dd className="flex items-center gap-1.5 font-semibold">
                <span className="text-lg leading-7.5 text-gray-900 md:text-2xl md:leading-9 dark:text-dark-50">
                    {formatNumber(value)}
                </span>
                {badge && (
                    <span className="rounded border border-gray-300 bg-gray-100 px-1.5 py-0.5 text-xs leading-4 whitespace-nowrap text-gray-700 dark:border-dark-700 dark:bg-transparent dark:text-dark-200">
                        {badge}
                    </span>
                )}
            </dd>
        </div>
    );
}

export function DelegateStats({ stats }: DelegateStatsProperties) {
    const terms = useNetworkTerms();

    return (
        <dl className="grid gap-px overflow-hidden rounded-lg border border-gray-300 bg-gray-300 sm:grid-cols-2 sm:rounded-xl md-lg:grid-cols-4 dark:border-dark-700 dark:bg-dark-700">
            <DelegateStat label={`Total ${terms.plural}`} value={stats.total} />
            <DelegateStat
                label={`Claimed ${terms.plural}`}
                value={stats.claimed}
                badge={shareOfTotal(stats.claimed, stats.total)}
            />
            <DelegateStat
                label="Pending confirmation"
                value={stats.pendingConfirmation}
                badge="Need attention"
            />
            <DelegateStat
                label={`Unclaimed ${terms.plural}`}
                value={stats.unclaimed}
                badge={shareOfTotal(stats.unclaimed, stats.total)}
            />
        </dl>
    );
}
