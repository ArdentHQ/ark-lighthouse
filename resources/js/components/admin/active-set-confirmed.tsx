import { cn, formatNumber } from '@/lib/utils';
import type { ActiveSetConfirmations } from '@/types';

type ActiveSetConfirmedProperties = {
    confirmations: ActiveSetConfirmations;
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
    return (
        <div className="flex flex-col gap-0.5 rounded bg-gray-200 px-4 py-2">
            <p className="text-[32px] leading-11.5 font-semibold text-gray-900">
                {formatNumber(confirmed)}
                <span className="text-xl leading-7 font-medium text-gray-500">
                    /{formatNumber(activeTotal)}
                </span>
            </p>
            <p className="text-sm leading-5 font-medium text-gray-700">
                {allConfirmed
                    ? 'All active delegates confirmed'
                    : 'Active delegates confirmed'}
            </p>
        </div>
    );
}

function MajorityStatus({
    aboveMajority,
    majorityThreshold,
    allConfirmed,
}: MajorityStatusProperties) {
    const isAboveMajority = allConfirmed || aboveMajority > 0;

    return (
        <div
            className={cn(
                'flex flex-col gap-0.5 rounded px-4 py-2',
                isAboveMajority ? 'bg-green-100' : 'bg-gray-200',
            )}
        >
            {allConfirmed ? (
                <p className="text-[32px] leading-11.5 font-semibold text-green-700">
                    All confirmed
                </p>
            ) : (
                <p
                    className={cn(
                        'text-[32px] leading-11.5 font-semibold',
                        isAboveMajority ? 'text-green-700' : 'text-gray-900',
                    )}
                >
                    +{formatNumber(aboveMajority)}
                    <span
                        className={cn(
                            'text-2xl leading-9',
                            !isAboveMajority && 'text-gray-500',
                        )}
                    >
                        {' '}
                        above majority
                    </span>
                </p>
            )}
            <p
                className={cn(
                    'text-sm leading-5 font-medium',
                    isAboveMajority ? 'text-green-700' : 'text-gray-700',
                )}
            >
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
        <div className="flex flex-col gap-1 rounded bg-gray-200 p-2">
            <div
                aria-hidden="true"
                className="relative h-4 overflow-hidden rounded-sm bg-gray-100"
            >
                <div
                    className="absolute inset-y-0 left-0 rounded-sm bg-gradient-to-r from-blue-200 to-blue-600"
                    style={{ width: `${confirmedShare}%` }}
                />
                {confirmed > 0 && (
                    <span
                        className="absolute inset-y-0 w-1.5 rounded-full bg-blue-600"
                        style={{ left: `calc(${confirmedShare}% + 2px)` }}
                    />
                )}
                <span
                    className="absolute inset-y-0.5 w-1 -translate-x-1/2 rounded-full bg-blue-200"
                    style={{ left: `${majorityShare}%` }}
                />
            </div>
            <div className="flex items-center text-sm leading-5">
                <span className="text-gray-700">{formatNumber(0)}</span>
                <span className="flex flex-1 items-center justify-center gap-2">
                    <span className="font-semibold text-gray-900">
                        {formatNumber(majorityThreshold)}
                    </span>
                    <span className="h-3 w-px bg-gray-300" />
                    <span className="text-gray-700">majority threshold</span>
                </span>
                <span className="text-gray-700">
                    {formatNumber(activeTotal)}
                </span>
            </div>
        </div>
    );
}

export function ActiveSetConfirmed({
    confirmations,
}: ActiveSetConfirmedProperties) {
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
        <section
            aria-labelledby="active-set-confirmed-heading"
            className="flex flex-col overflow-hidden rounded-xl border border-gray-300 bg-white"
        >
            <div className="flex flex-col gap-2 px-4 pt-3 pb-4">
                <h2
                    id="active-set-confirmed-heading"
                    className="text-lg leading-7.5 font-semibold text-gray-900"
                >
                    Active set confirmed
                </h2>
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
            </div>
            <p className="border-t border-gray-300 bg-gray-100 px-4 py-3 text-sm leading-5 text-gray-700">
                {formatNumber(notConfirmed)} active delegates haven't confirmed;{' '}
                {formatNumber(unclaimed)} are unclaimed.
            </p>
        </section>
    );
}
