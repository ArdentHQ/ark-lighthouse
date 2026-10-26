import { Info } from 'lucide-react';
import { formatNumber } from '@/lib/utils';
import type { ObservedVersions } from '@/types';

type ObservedOnChainProperties = {
    observed: ObservedVersions;
};

type ObservedCountProperties = {
    label: string;
    value: number;
};

function ObservedCount({ label, value }: ObservedCountProperties) {
    return (
        <div className="flex items-center justify-between gap-2 rounded-sm bg-gray-200 px-3 py-1">
            <span className="text-sm leading-5 text-gray-700">{label}</span>
            <span className="text-sm leading-5 font-semibold text-gray-900">
                {formatNumber(value)}
            </span>
        </div>
    );
}

export function ObservedOnChain({ observed }: ObservedOnChainProperties) {
    const {
        version,
        observed: observedCount,
        confirmedNotObserved,
        observedNotConfirmed,
        versionUnavailable,
    } = observed;

    return (
        <section
            aria-labelledby="observed-on-chain-heading"
            className="flex flex-col overflow-hidden rounded-xl border border-gray-300 bg-white"
        >
            <div className="flex flex-col gap-3 px-4 pt-3 pb-4">
                <h2
                    id="observed-on-chain-heading"
                    className="text-lg leading-7.5 font-semibold text-gray-900"
                >
                    Observed on-chain
                </h2>
                <p className="rounded-lg border border-gray-200 bg-gradient-to-l from-white to-gray-200 px-3 py-1 text-2xl leading-9">
                    <span className="font-semibold text-gray-900">
                        {formatNumber(observedCount)}
                    </span>
                    <span className="font-medium text-gray-500">
                        {' '}
                        observed
                        {version ? ` on ${version}` : ''}
                    </span>
                </p>
                <div className="grid gap-0.5 md-lg:grid-cols-3 lg:grid-cols-1">
                    <ObservedCount
                        label="Confirmed, version not observed"
                        value={confirmedNotObserved}
                    />
                    <ObservedCount
                        label={
                            version
                                ? `Observed on ${version}, not confirmed`
                                : 'Observed, not confirmed'
                        }
                        value={observedNotConfirmed}
                    />
                    <ObservedCount
                        label="Version unavailable"
                        value={versionUnavailable}
                    />
                </div>
            </div>
            <p className="flex items-center justify-between gap-2 border-t border-gray-300 bg-gray-100 px-4 py-3 text-sm leading-5 text-gray-700">
                Estimated from recent block activity
                <Info
                    aria-label="How the observed versions are estimated"
                    className="size-4 shrink-0 text-gray-500"
                />
            </p>
        </section>
    );
}
