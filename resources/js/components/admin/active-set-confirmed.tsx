import type { CSSProperties, ReactNode } from 'react';
import { ValueSkeleton } from '@/components/value-skeleton';
import { useNetworkTerms } from '@/hooks/use-network-terms';
import { formatNumber } from '@/lib/utils';
import type { ActiveSetConfirmations } from '@/types';

type ActiveSetConfirmedProperties = {
    confirmations?: ActiveSetConfirmations;
};

type ActiveSetConfirmedFrameProperties = {
    isLoading?: boolean;
    children: ReactNode;
    footer: ReactNode;
};

type ConfirmedCountProperties = {
    confirmed: number;
    activeTotal: number;
    allConfirmed: boolean;
};

type MajorityStatusProperties = {
    aboveMajority: number;
    majorityThreshold: number;
    allConfirmed: boolean;
};

type ConfirmationProgressProperties = {
    confirmed: number;
    activeTotal: number;
    majorityThreshold: number;
};

function shareOfActiveSet(value: number, activeTotal: number): number {
    if (activeTotal === 0) {
        return 0;
    }

    return Math.min(Math.max(value, 0) / activeTotal, 1) * 100;
}

function ConfirmedCount({
    confirmed,
    activeTotal,
    allConfirmed,
}: ConfirmedCountProperties) {
    const terms = useNetworkTerms();

    return (
        <div className="flex flex-col gap-0.5 rounded bg-gray-200 px-4 py-2 dark:bg-dark-800">
            <p className="text-2xl leading-9 font-medium text-gray-900 sm:text-[32px] sm:leading-11.5 sm:font-semibold dark:text-dark-50">
                {formatNumber(confirmed)}
                <span className="align-top text-base leading-7 text-gray-500 sm:text-xl sm:leading-9 dark:text-dark-300">
                    /{formatNumber(activeTotal)}
                </span>
            </p>
            <p className="text-xs leading-4 font-medium text-gray-700 sm:text-sm sm:leading-5 dark:text-dark-200">
                {allConfirmed
                    ? `All active ${terms.plural} confirmed`
                    : `Active ${terms.plural} confirmed`}
            </p>
        </div>
    );
}

function MajorityStatus({
    aboveMajority,
    majorityThreshold,
    allConfirmed,
}: MajorityStatusProperties) {
    return (
        <div className="flex flex-col gap-0.5 rounded bg-green-100 px-4 py-2 dark:bg-green-900">
            <p className="text-2xl leading-9 font-medium text-green-700 sm:text-[32px] sm:leading-11.5 sm:font-semibold dark:text-green-500">
                {allConfirmed ? (
                    'All confirmed'
                ) : (
                    <>
                        +{formatNumber(aboveMajority)}
                        <span className="align-top text-base leading-7 sm:text-xl sm:leading-9">
                            {' '}
                            above majority
                        </span>
                    </>
                )}
            </p>
            <p className="text-xs leading-4 font-medium text-green-800 sm:text-sm sm:leading-5 dark:text-green-500">
                {formatNumber(majorityThreshold)} needed for majority
            </p>
        </div>
    );
}

function ConfirmationProgress({
    confirmed,
    activeTotal,
    majorityThreshold,
}: ConfirmationProgressProperties) {
    const confirmedShare = shareOfActiveSet(confirmed, activeTotal);
    const majorityShare = shareOfActiveSet(majorityThreshold, activeTotal);

    return (
        <div
            className="flex flex-col gap-1 rounded bg-gray-200 p-2 dark:bg-dark-800"
            style={{ '--majority-share': `${majorityShare}%` } as CSSProperties}
        >
            <div
                aria-hidden="true"
                className="relative h-4 overflow-hidden rounded-xs bg-gray-100 dark:bg-dark-900"
            >
                <div
                    className="absolute inset-y-0 left-0 rounded-xs bg-gradient-to-r from-blue-200 to-blue-600 dark:from-dark-blue-700 dark:to-dark-blue-400"
                    style={{ width: `${confirmedShare}%` }}
                />
                {confirmed > 0 && (
                    <span
                        className="absolute inset-y-0 w-1.5 rounded-xs bg-blue-600 dark:bg-dark-blue-400"
                        style={{ left: `calc(${confirmedShare}% + 2px)` }}
                    />
                )}
                <span className="absolute inset-y-0.5 left-(--majority-share) w-1 rounded-[1px] bg-blue-200 dark:bg-dark-blue-700" />
            </div>
            <div className="relative flex items-center text-xs leading-4 font-medium text-gray-700 dark:text-dark-200">
                <span>{formatNumber(0)}</span>
                <span className="flex flex-1 items-center justify-center gap-2 sm:absolute sm:inset-y-0 sm:left-(--majority-share) sm:gap-0">
                    <span className="sm:absolute sm:right-full sm:pr-2">
                        {formatNumber(majorityThreshold)}
                    </span>
                    <span className="h-3 w-px bg-gray-300 dark:bg-dark-600" />
                    <span className="font-semibold sm:pl-2">
                        majority threshold
                    </span>
                </span>
                <span className="ml-auto">{formatNumber(activeTotal)}</span>
            </div>
        </div>
    );
}

function ActiveSetConfirmedFrame({
    isLoading = false,
    children,
    footer,
}: ActiveSetConfirmedFrameProperties) {
    return (
        <section
            aria-labelledby="active-set-confirmed-heading"
            aria-busy={isLoading}
            className="flex flex-col overflow-hidden rounded-md border border-gray-300 bg-white dark:border-dark-700 dark:bg-dark-900"
        >
            <div className="flex flex-1 flex-col gap-2 px-4 pt-3 pb-4">
                <h2
                    id="active-set-confirmed-heading"
                    className="text-base leading-6 font-semibold text-gray-900 sm:text-lg sm:leading-7.5 dark:text-dark-50"
                >
                    Active set confirmed
                </h2>
                {children}
            </div>
            <p className="border-t border-gray-300 bg-gray-100 px-4 py-2 text-xs leading-4 font-medium text-gray-700 dark:border-dark-700 dark:bg-dark-950 dark:text-dark-300">
                {footer}
            </p>
        </section>
    );
}

function ActiveSetConfirmedLoading() {
    const terms = useNetworkTerms();

    return (
        <ActiveSetConfirmedFrame
            isLoading
            footer={<ValueSkeleton className="h-3 w-64 max-w-full" />}
        >
            <div className="grid gap-2 sm:grid-cols-2">
                <div className="flex flex-col gap-0.5 rounded bg-gray-200 px-4 py-2 dark:bg-dark-800">
                    <p className="flex h-9 items-center sm:h-11.5">
                        <ValueSkeleton className="h-6 w-10 bg-gray-300 sm:h-8 sm:w-12 dark:bg-dark-700" />
                    </p>
                    <p className="text-xs leading-4 font-medium text-gray-700 sm:text-sm sm:leading-5 dark:text-dark-200">
                        Active {terms.plural} confirmed
                    </p>
                </div>
                <div className="flex flex-col gap-0.5 rounded bg-green-100 px-4 py-2 dark:bg-green-900">
                    <p className="flex h-9 items-center sm:h-11.5">
                        <ValueSkeleton className="h-6 w-10 bg-green-200 sm:h-8 sm:w-12 dark:bg-green-800" />
                    </p>
                    <p className="flex items-center gap-1 text-xs leading-4 font-medium text-green-800 sm:text-sm sm:leading-5 dark:text-green-500">
                        <ValueSkeleton className="h-3 w-5 bg-green-200 dark:bg-green-800" />
                        needed for majority
                    </p>
                </div>
            </div>
            <div className="flex flex-col gap-1 rounded bg-gray-200 p-2 dark:bg-dark-800">
                <div
                    aria-hidden="true"
                    className="relative h-4 overflow-hidden rounded-xs bg-gray-100 dark:bg-dark-900"
                >
                    <span className="absolute inset-y-0.5 left-1/2 w-1 rounded-[1px] bg-blue-200 dark:bg-dark-blue-700" />
                </div>
                <div className="flex items-center justify-between text-xs leading-4 font-medium text-gray-700 dark:text-dark-200">
                    <span>{formatNumber(0)}</span>
                    <ValueSkeleton className="h-3 w-4 bg-gray-300 dark:bg-dark-700" />
                </div>
            </div>
        </ActiveSetConfirmedFrame>
    );
}

export function ActiveSetConfirmed({
    confirmations,
}: ActiveSetConfirmedProperties) {
    const terms = useNetworkTerms();

    if (confirmations === undefined) {
        return <ActiveSetConfirmedLoading />;
    }

    const {
        activeTotal,
        confirmed,
        majorityThreshold,
        aboveMajority,
        notConfirmed,
        unclaimed,
    } = confirmations;
    const allConfirmed = activeTotal > 0 && confirmed >= activeTotal;

    return (
        <ActiveSetConfirmedFrame
            footer={
                <>
                    {formatNumber(notConfirmed)} active {terms.plural} haven't
                    confirmed; {formatNumber(unclaimed)} are unclaimed.
                </>
            }
        >
            <div className="grid gap-2 sm:grid-cols-2">
                <ConfirmedCount
                    confirmed={confirmed}
                    activeTotal={activeTotal}
                    allConfirmed={allConfirmed}
                />
                <MajorityStatus
                    aboveMajority={aboveMajority}
                    majorityThreshold={majorityThreshold}
                    allConfirmed={allConfirmed}
                />
            </div>
            <ConfirmationProgress
                confirmed={confirmed}
                activeTotal={activeTotal}
                majorityThreshold={majorityThreshold}
            />
        </ActiveSetConfirmedFrame>
    );
}
