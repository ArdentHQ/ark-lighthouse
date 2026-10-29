import InfoOutlineIcon from '@/../images/icons/info-outline.svg?react';
import {
    Tooltip,
    TooltipContent,
    TooltipTrigger,
} from '@/components/ui/tooltip';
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
        <div className="flex items-center justify-between gap-2 rounded-xs bg-gray-200 px-3 py-1 text-xs leading-4 sm:text-sm sm:leading-5">
            <span className="text-gray-700">{label}</span>
            <span className="font-medium text-gray-900 sm:font-semibold">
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
            className="flex flex-col overflow-hidden rounded-md border border-gray-300 bg-white"
        >
            <div className="flex flex-1 flex-col gap-3 px-4 pt-3 pb-4">
                <h2
                    id="observed-on-chain-heading"
                    className="text-base leading-6 font-semibold text-gray-900 sm:text-lg sm:leading-7.5"
                >
                    Observed on-chain
                </h2>
                <p className="rounded border border-gray-200 bg-gradient-to-l from-white to-gray-200 px-3 py-1 text-lg leading-7.5 font-semibold sm:rounded-md sm:text-2xl sm:leading-9">
                    <span className="text-gray-900">
                        {formatNumber(observedCount)}
                    </span>
                    <span className="text-gray-500">
                        {' '}
                        observed
                        {version ? ` on ${version}` : ''}
                    </span>
                </p>
                <div className="grid gap-0.5 overflow-hidden rounded-md md-lg:grid-cols-3 lg:grid-cols-1">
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
            <p className="flex items-center justify-between gap-2 border-t border-gray-300 bg-gray-100 px-4 py-2 text-xs leading-4 font-medium text-gray-700">
                Estimated from recent block activity
                <Tooltip>
                    <TooltipTrigger
                        aria-label="How the observed versions are estimated"
                        className="flex shrink-0 cursor-pointer rounded-full outline-none focus-visible:ring-3 focus-visible:ring-blue-600/50"
                    >
                        <InfoOutlineIcon
                            aria-hidden="true"
                            className="size-3 text-blue-gray-500"
                        />
                    </TooltipTrigger>
                    <TooltipContent className="max-w-84">
                        Version data is estimated from recent block activity and
                        may not be available for every delegate.
                    </TooltipContent>
                </Tooltip>
            </p>
        </section>
    );
}
