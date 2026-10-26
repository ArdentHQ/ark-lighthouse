import { Link } from '@inertiajs/react';
import dashIcon from '@/../images/icons/dash.svg';
import doubleCheckIcon from '@/../images/icons/double-check.svg';
import { DelegateClaimBadge } from '@/components/home/delegate-claim-badge';
import { DelegateStatusBadge } from '@/components/home/delegate-status-badge';
import { MiddleTruncation } from '@/components/middle-truncation';
import { cn, formatNumber } from '@/lib/utils';
import { delegates as adminDelegates } from '@/routes/admin';
import type {
    AwaitingConfirmation,
    AwaitingConfirmationDelegate,
} from '@/types';

type DelegatesAwaitingConfirmationProperties = {
    awaitingConfirmation: AwaitingConfirmation;
};

type DelegatesAwaitingConfirmationRowProperties = {
    delegate: AwaitingConfirmationDelegate;
};

type DelegatesAwaitingConfirmationCardProperties = {
    delegate: AwaitingConfirmationDelegate;
};

type DelegatesAwaitingConfirmationFieldProperties = {
    label: string;
    children: React.ReactNode;
};

type DelegatesAwaitingConfirmationFooterProperties = {
    total: number;
    unclaimed: number;
};

type ClaimIconProperties = {
    isClaimed: boolean;
};

type NotificationBadgeProperties = {
    isNotified: boolean;
};

type ViewButtonProperties = {
    username: string;
};

const dashedLineClassName =
    'h-px bg-[repeating-linear-gradient(to_right,var(--color-gray-300)_0_2px,transparent_2px_4px)]';

export function DelegatesAwaitingConfirmation({
    awaitingConfirmation,
}: DelegatesAwaitingConfirmationProperties) {
    const { delegates, total, unclaimed } = awaitingConfirmation;
    const isEmpty = delegates.length === 0;

    return (
        <section
            aria-labelledby="awaiting-confirmation-heading"
            className="flex flex-col gap-3 sm:rounded-md sm:border sm:border-gray-300 sm:bg-white sm:px-4 sm:pt-3 sm:pb-4 md:px-0"
        >
            <h2
                id="awaiting-confirmation-heading"
                className="text-base leading-6 font-semibold text-gray-900 md:px-6 md:text-lg md:leading-7.5"
            >
                Delegates awaiting confirmation
            </h2>

            <div className="flex flex-col gap-3 md:gap-0">
                <table className="w-full table-fixed border-collapse text-sm leading-5 font-semibold max-md:hidden">
                    <thead className="bg-gray-100 text-left text-gray-700">
                        <tr className="border-t border-gray-300">
                            <th scope="col" className="w-20.5 py-2 pl-6">
                                Rank
                            </th>
                            <th scope="col" className="py-2 md-lg:w-48.75">
                                Delegate
                            </th>
                            <th scope="col" className="w-29 py-2 md-lg:w-auto">
                                Status
                            </th>
                            <th scope="col" className="w-17 py-2 md-lg:w-auto">
                                Claim
                            </th>
                            <th scope="col" className="w-18 py-2 md-lg:w-auto">
                                <span
                                    aria-hidden="true"
                                    className="md-lg:hidden"
                                >
                                    Confirm.
                                </span>
                                <span className="max-md-lg:sr-only">
                                    Confirmation
                                </span>
                            </th>
                            <th scope="col" className="w-26 py-2 md-lg:w-auto">
                                Notification
                            </th>
                            <th
                                scope="col"
                                className="w-20 py-2 pr-6 text-right md-lg:w-24"
                            >
                                Action
                            </th>
                        </tr>
                    </thead>
                    <tbody>
                        {isEmpty && (
                            <tr>
                                <td
                                    colSpan={7}
                                    className="px-6 py-3 text-center text-gray-900"
                                >
                                    No delegates awaiting confirmation
                                </td>
                            </tr>
                        )}
                        {delegates.map((delegate) => (
                            <DelegatesAwaitingConfirmationRow
                                key={delegate.address}
                                delegate={delegate}
                            />
                        ))}
                    </tbody>
                </table>

                {isEmpty && (
                    <p className="text-center text-sm leading-5 font-semibold text-gray-900 md:hidden">
                        No delegates awaiting confirmation
                    </p>
                )}

                <ul className="flex flex-col gap-3 md:hidden">
                    {delegates.map((delegate) => (
                        <DelegatesAwaitingConfirmationCard
                            key={delegate.address}
                            delegate={delegate}
                        />
                    ))}
                </ul>

                <span
                    aria-hidden="true"
                    className={cn(dashedLineClassName, 'sm:hidden')}
                />

                <DelegatesAwaitingConfirmationFooter
                    total={total}
                    unclaimed={unclaimed}
                />
            </div>
        </section>
    );
}

function DelegatesAwaitingConfirmationRow({
    delegate,
}: DelegatesAwaitingConfirmationRowProperties) {
    return (
        <tr className="group relative">
            <td className="py-3 pl-6 text-gray-700">
                <span
                    aria-hidden="true"
                    className={cn(
                        dashedLineClassName,
                        'absolute inset-x-6 bottom-0 group-last:hidden',
                    )}
                />
                {formatRank(delegate.rank)}
            </td>
            <td className="py-3 pr-4 text-gray-900">
                <MiddleTruncation>{delegate.username}</MiddleTruncation>
            </td>
            <td className="py-3">
                <span className="flex">
                    <DelegateStatusBadge status={delegate.status} />
                </span>
            </td>
            <td className="py-3">
                <span className="flex md-lg:hidden">
                    <ClaimIcon isClaimed={delegate.is_claimed} />
                </span>
                <span className="flex max-md-lg:hidden">
                    <DelegateClaimBadge isClaimed={delegate.is_claimed} />
                </span>
            </td>
            <td className="py-3">
                <span className="flex md-lg:hidden">
                    <PendingIcon />
                </span>
                <span className="flex max-md-lg:hidden">
                    <PendingBadge />
                </span>
            </td>
            <td className="py-3">
                <span className="flex">
                    <NotificationBadge isNotified={delegate.is_notified} />
                </span>
            </td>
            <td className="py-3 pr-6 text-right">
                <ViewButton username={delegate.username} />
            </td>
        </tr>
    );
}

function DelegatesAwaitingConfirmationCard({
    delegate,
}: DelegatesAwaitingConfirmationCardProperties) {
    return (
        <li className="overflow-hidden rounded-md border border-gray-300 bg-white sm:rounded">
            <div className="flex items-center justify-between gap-2 bg-gray-100 px-4 py-3 text-sm leading-5 font-semibold">
                <span className="flex min-w-0 flex-1 items-center gap-3">
                    <span className="shrink-0 text-gray-700">
                        #{formatRank(delegate.rank)}
                    </span>
                    <span
                        aria-hidden="true"
                        className="h-4.25 w-px shrink-0 bg-gray-300"
                    />
                    <span className="min-w-0 flex-1 text-gray-900">
                        <MiddleTruncation>{delegate.username}</MiddleTruncation>
                    </span>
                </span>
                <ViewButton username={delegate.username} />
            </div>
            <dl className="flex flex-col gap-4 px-4 pt-3 pb-4 sm:grid sm:grid-cols-[14.1875rem_11.375rem_1fr] sm:gap-0">
                <DelegatesAwaitingConfirmationField label="Status">
                    <DelegateStatusBadge status={delegate.status} />
                    <DelegateClaimBadge isClaimed={delegate.is_claimed} />
                </DelegatesAwaitingConfirmationField>
                <DelegatesAwaitingConfirmationField label="Confirmation">
                    <PendingBadge />
                </DelegatesAwaitingConfirmationField>
                <DelegatesAwaitingConfirmationField label="Notification">
                    <NotificationBadge isNotified={delegate.is_notified} />
                </DelegatesAwaitingConfirmationField>
            </dl>
        </li>
    );
}

function DelegatesAwaitingConfirmationField({
    label,
    children,
}: DelegatesAwaitingConfirmationFieldProperties) {
    return (
        <div className="flex flex-col gap-1">
            <dt className="text-sm leading-5 font-semibold text-gray-700">
                {label}
            </dt>
            <dd className="flex gap-2">{children}</dd>
        </div>
    );
}

function DelegatesAwaitingConfirmationFooter({
    total,
    unclaimed,
}: DelegatesAwaitingConfirmationFooterProperties) {
    const notConfirmedLabel =
        total === 1
            ? 'active delegate has not confirmed'
            : 'active delegates have not confirmed';

    return (
        <div className="flex flex-wrap items-center justify-between gap-x-2 gap-y-1 text-sm leading-5 font-semibold text-gray-700 md:border-t md:border-gray-300 md:px-6 md:pt-3">
            <p className="flex flex-wrap items-center gap-x-2 max-sm:contents">
                <span className="max-sm:w-full">
                    {formatNumber(total)} {notConfirmedLabel}
                </span>
                <span
                    aria-hidden="true"
                    className="h-3 w-px bg-gray-300 max-sm:hidden"
                />
                <span>
                    {formatNumber(unclaimed)} {unclaimed === 1 ? 'is' : 'are'}{' '}
                    unclaimed
                </span>
            </p>
            {total > 0 && (
                <Link
                    href={adminDelegates()}
                    className="-mx-1 cursor-pointer rounded px-1 text-blue-600 outline-none transition-default hover:text-blue-700 focus-visible:ring-3 focus-visible:ring-blue-600/50"
                >
                    View all {formatNumber(total)}
                </Link>
            )}
        </div>
    );
}

function ClaimIcon({ isClaimed }: ClaimIconProperties) {
    return (
        <span
            className={cn(
                'flex size-5.5 items-center justify-center rounded border',
                isClaimed ? 'border-green-200 bg-green-100' : 'border-gray-300',
            )}
        >
            <img
                src={isClaimed ? doubleCheckIcon : dashIcon}
                alt=""
                width={12}
                height={12}
            />
            <span className="sr-only">
                {isClaimed ? 'Claimed' : 'Not Claimed'}
            </span>
        </span>
    );
}

function PendingIcon() {
    return (
        <span className="flex size-5.5 items-center justify-center rounded border border-gray-300">
            <img src={dashIcon} alt="" width={12} height={12} />
            <span className="sr-only">Pending</span>
        </span>
    );
}

function PendingBadge() {
    return (
        <span className="inline-flex w-25.75 justify-center rounded border border-gray-300 px-2 py-0.5 text-xs leading-4 font-semibold whitespace-nowrap text-gray-500">
            Pending
        </span>
    );
}

function NotificationBadge({ isNotified }: NotificationBadgeProperties) {
    return (
        <span
            className={cn(
                'inline-flex rounded border border-gray-300 bg-white px-2 py-0.5 text-xs leading-4 font-semibold whitespace-nowrap',
                isNotified ? 'text-gray-700' : 'text-gray-500',
            )}
        >
            {isNotified ? 'Email Sent' : 'Not Available'}
        </span>
    );
}

function ViewButton({ username }: ViewButtonProperties) {
    return (
        <button
            type="button"
            aria-label={`View ${username}`}
            className="-mx-2 -my-0.5 cursor-pointer rounded px-2 py-0.5 text-sm leading-5 font-semibold text-blue-600 outline-none transition-default hover:bg-blue-200 hover:text-blue-700 focus-visible:ring-3 focus-visible:ring-blue-600/50"
        >
            View
        </button>
    );
}

function formatRank(rank: number | null): string {
    return rank === null ? '-' : formatNumber(rank);
}
