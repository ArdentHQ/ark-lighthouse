import InfoOutlineIcon from '@/../images/icons/info-outline.svg?react';
import {
    Tooltip,
    TooltipContent,
    TooltipTrigger,
} from '@/components/ui/tooltip';
import { ValueSkeleton } from '@/components/value-skeleton';
import { useNetworkTerms } from '@/hooks/use-network-terms';
import { formatActivationDate } from '@/lib/dates';
import { formatNumber } from '@/lib/utils';
import type { ObservedVersions } from '@/types';

type ObservedOnChainProperties = {
    version: ObservedVersions['version'];
    counts?: Omit<ObservedVersions, 'version'>;
};

type ObservedLastUpdatedProperties = {
    observedAt: string | null;
};

type ObservedCountProperties = {
    label: string;
    value?: number;
};

function ObservedLastUpdated({ observedAt }: ObservedLastUpdatedProperties) {
    const message =
        observedAt === null
            ? 'Not observed yet'
            : `Last updated ${formatActivationDate(observedAt)} UTC`;

    return (
        <Tooltip>
            <TooltipTrigger
                aria-label={message}
                className="flex shrink-0 cursor-pointer rounded-full outline-none focus-visible:ring-3 focus-visible:ring-blue-600/50"
            >
                <InfoOutlineIcon
                    aria-hidden="true"
                    className="size-4 text-blue-gray-500 dark:text-dark-blue-300"
                />
            </TooltipTrigger>
            <TooltipContent>{message}</TooltipContent>
        </Tooltip>
    );
}

function ObservedCount({ label, value }: ObservedCountProperties) {
    return (
        <div className="flex items-center justify-between gap-2 rounded-xs bg-gray-200 px-3 py-1 text-xs leading-4 sm:text-sm sm:leading-5 dark:bg-dark-800">
            <span className="text-gray-700 dark:text-dark-300">{label}</span>
            {value === undefined ? (
                <ValueSkeleton className="h-3.5 w-3 shrink-0 bg-gray-300 lg:w-7 dark:bg-dark-700" />
            ) : (
                <span className="font-medium text-gray-900 sm:font-semibold dark:text-dark-50">
                    {formatNumber(value)}
                </span>
            )}
        </div>
    );
}

export function ObservedOnChain({
    version,
    counts,
}: ObservedOnChainProperties) {
    const terms = useNetworkTerms();

    return (
        <section
            aria-labelledby="observed-on-chain-heading"
            aria-busy={counts === undefined}
            className="flex flex-col overflow-hidden rounded-md border border-gray-300 bg-white dark:border-dark-700 dark:bg-dark-900"
        >
            <div className="flex flex-1 flex-col gap-3 px-4 pt-3 pb-4">
                <div className="flex items-center gap-2">
                    <h2
                        id="observed-on-chain-heading"
                        className="text-base leading-6 font-semibold text-gray-900 sm:text-lg sm:leading-7.5 dark:text-dark-50"
                    >
                        Observed on-chain
                    </h2>
                    {counts !== undefined && (
                        <ObservedLastUpdated observedAt={counts.observedAt} />
                    )}
                </div>
                <p className="rounded border border-gray-200 bg-gradient-to-l from-white to-gray-200 px-3 py-1 text-lg leading-7.5 font-semibold sm:rounded-md sm:text-2xl sm:leading-9 dark:border-dark-800 dark:from-dark-900 dark:to-dark-800">
                    {counts === undefined ? (
                        <ValueSkeleton className="h-5 w-5 bg-gray-300 sm:h-6 sm:w-6.5 dark:bg-dark-700" />
                    ) : (
                        <span className="text-gray-900 dark:text-dark-50">
                            {formatNumber(counts.observed)}
                        </span>
                    )}
                    <span className="text-gray-500 dark:text-dark-300">
                        {' '}
                        observed
                        {version ? ` on ${version}` : ''}
                    </span>
                </p>
                <div className="grid gap-0.5 overflow-hidden rounded-md md-lg:grid-cols-2 lg:grid-cols-1">
                    <ObservedCount
                        label="Confirmed, version not observed"
                        value={counts?.confirmedNotObserved}
                    />
                    <ObservedCount
                        label={
                            version
                                ? `Observed on ${version}, not confirmed`
                                : 'Observed, not confirmed'
                        }
                        value={counts?.observedNotConfirmed}
                    />
                    <ObservedCount
                        label="Observed on an older version"
                        value={counts?.observedOutdated}
                    />
                    <ObservedCount
                        label="Version unavailable"
                        value={counts?.versionUnavailable}
                    />
                </div>
            </div>
            <p className="flex items-center justify-between gap-2 border-t border-gray-300 bg-gray-100 px-4 py-2 text-xs leading-4 font-medium text-gray-700 dark:border-dark-700 dark:bg-dark-950 dark:text-dark-300">
                Estimated from recent block activity
                <Tooltip>
                    <TooltipTrigger
                        aria-label="How the observed versions are estimated"
                        className="flex shrink-0 cursor-pointer rounded-full outline-none focus-visible:ring-3 focus-visible:ring-blue-600/50"
                    >
                        <InfoOutlineIcon
                            aria-hidden="true"
                            className="size-3 text-blue-gray-500 dark:text-dark-blue-300"
                        />
                    </TooltipTrigger>
                    <TooltipContent className="max-w-84">
                        Version data is estimated from recent block activity and
                        may not be available for every {terms.singular}.
                    </TooltipContent>
                </Tooltip>
            </p>
        </section>
    );
}
