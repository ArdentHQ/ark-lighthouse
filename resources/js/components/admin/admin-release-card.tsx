import { useHttp } from '@inertiajs/react';
import { useState } from 'react';
import type { ReactNode } from 'react';
import { toast } from 'sonner';
import WarningIcon from '@/../images/icons/warning.svg?react';
import { ReleaseActionsMenu } from '@/components/admin/release-actions-menu';
import { ReleaseRemindersPanel } from '@/components/admin/release-reminders-panel';
import type { ReleaseReminders } from '@/components/admin/release-reminders-panel';
import { ReleaseStatusBadge } from '@/components/admin/release-status-badge';
import { Divider } from '@/components/divider';
import { ReleaseTypeBadge } from '@/components/release-type-badge';
import {
    Tooltip,
    TooltipContent,
    TooltipTrigger,
} from '@/components/ui/tooltip';
import { useNetworkTerms } from '@/hooks/use-network-terms';
import { formatActivationDate, formatCalendarDate } from '@/lib/dates';
import { cn, formatNumber, formatPercentage } from '@/lib/utils';
import type { AdminRelease } from '@/types';
import { index as releaseReminders } from '@/routes/admin/releases/reminders';

type AdminReleaseCardProperties = {
    release: AdminRelease;
    onEdit: () => void;
};

type ContinueEditingButtonProperties = {
    onClick: () => void;
};

type ReleaseCardSectionProperties = {
    release: AdminRelease;
};

type ConfirmationBarProperties = {
    release: AdminRelease;
    ratio: number;
};

type ContactUnconfirmedButtonProperties = {
    release: AdminRelease;
    unconfirmedCount: number;
};

type ReleaseDetailRowProperties = {
    label: string;
    children: ReactNode;
};

function ConfirmationBar({ release, ratio }: ConfirmationBarProperties) {
    const terms = useNetworkTerms();
    const isNetworkUpgrade = release.type === 'network_upgrade';
    const threshold =
        release.active_count === 0
            ? null
            : Math.min(
                  release.required_confirmations / release.active_count,
                  1,
              );

    return (
        <div
            role="progressbar"
            aria-label={`Confirmed ${terms.plural}`}
            aria-valuemin={0}
            aria-valuemax={release.active_count}
            aria-valuenow={release.confirmed}
            className="relative h-4 rounded-xs bg-gray-200 p-0.5 dark:bg-dark-950"
        >
            {release.confirmed > 0 && (
                <div
                    className="flex h-3 gap-0.5"
                    style={{ width: `${ratio * 100}%` }}
                >
                    <span
                        className={cn(
                            'flex-1 rounded-[1px] bg-linear-to-r',
                            isNetworkUpgrade
                                ? 'from-yellow-100 to-yellow-600 dark:from-yellow-800'
                                : 'from-blue-200 to-blue-600 dark:from-dark-blue-700 dark:to-dark-blue-400',
                        )}
                    />
                    <span
                        className={cn(
                            'w-1.25 shrink-0 rounded-[1px]',
                            isNetworkUpgrade
                                ? 'bg-yellow-600'
                                : 'bg-blue-600 dark:bg-dark-blue-400',
                        )}
                    />
                </div>
            )}
            {threshold !== null && (
                <span
                    aria-hidden="true"
                    className={cn(
                        'absolute top-1 h-2 w-1 -translate-x-1/2 rounded-[1px] bg-blue-200',
                        isNetworkUpgrade
                            ? 'dark:bg-dark-500'
                            : 'dark:bg-dark-blue-700',
                    )}
                    style={{ left: `${threshold * 100}%` }}
                />
            )}
        </div>
    );
}

function ContactUnconfirmedButton({
    release,
    unconfirmedCount,
}: ContactUnconfirmedButtonProperties) {
    const terms = useNetworkTerms();
    const remindersRequest = useHttp<Record<string, never>, ReleaseReminders>();
    const [reminders, setReminders] = useState<ReleaseReminders>();
    const [isPanelOpen, setIsPanelOpen] = useState(false);
    const [panelKey, setPanelKey] = useState(0);
    const failureMessage = `The unconfirmed ${terms.plural} could not be loaded. Please try again.`;

    function handleClick(): void {
        if (remindersRequest.processing) {
            return;
        }

        remindersRequest
            .submit(releaseReminders(release.id))
            .then((result: ReleaseReminders | undefined) => {
                if (result === undefined) {
                    toast.error(failureMessage);

                    return;
                }

                setReminders(result);
                setPanelKey((key) => key + 1);
                setIsPanelOpen(true);
            })
            .catch(() => toast.error(failureMessage));
    }

    return (
        <>
            <button
                type="button"
                onClick={handleClick}
                disabled={remindersRequest.processing}
                className="cursor-pointer rounded font-semibold text-blue-600 underline outline-none transition-default hover:text-blue-700 focus-visible:ring-3 focus-visible:ring-blue-600/50 disabled:cursor-not-allowed disabled:text-blue-400 dark:text-dark-blue-400 dark:hover:text-dark-blue-500"
            >
                Contact {formatNumber(unconfirmedCount)} unconfirmed
                <span className="max-md:sr-only">
                    {' '}
                    {unconfirmedCount === 1 ? terms.singular : terms.plural}
                </span>
            </button>
            {reminders !== undefined && (
                <ReleaseRemindersPanel
                    key={panelKey}
                    release={release}
                    reminders={reminders}
                    open={isPanelOpen}
                    onOpenChange={setIsPanelOpen}
                />
            )}
        </>
    );
}

function ReleaseConfirmations({ release }: ReleaseCardSectionProperties) {
    const ratio =
        release.active_count === 0
            ? 0
            : Math.min(release.confirmed / release.active_count, 1);
    const remaining =
        release.type === 'network_upgrade'
            ? Math.max(0, release.required_confirmations - release.confirmed)
            : 0;
    const unconfirmed = Math.max(0, release.active_count - release.confirmed);

    return (
        <div className="flex flex-col gap-2 dashed-border-top pt-3">
            <div className="flex flex-col gap-1">
                <p className="flex items-center gap-1 text-xs leading-4 font-medium text-gray-700 sm:text-sm sm:leading-5 dark:text-dark-200">
                    Confirmed:
                    <span className="font-semibold text-gray-900 dark:text-dark-50">
                        {formatNumber(release.confirmed)} /{' '}
                        {formatNumber(release.active_count)}
                    </span>
                    <Divider />
                    {formatPercentage(ratio)}
                </p>
                <ConfirmationBar release={release} ratio={ratio} />
            </div>
            {remaining > 0 && (
                <div className="flex flex-col overflow-hidden rounded-lg border border-yellow-200 text-sm leading-5 sm:flex-row sm:items-start sm:justify-between sm:gap-4 sm:bg-yellow-50 sm:px-3 sm:py-2 dark:border-yellow-300 dark:sm:bg-dark-900">
                    <p className="flex items-start gap-2 bg-yellow-100 px-3 py-2 text-xs leading-4 font-medium text-yellow-900 sm:items-center sm:bg-transparent sm:p-0 sm:text-sm sm:leading-5 dark:bg-dark-900 dark:text-yellow-800">
                        <WarningIcon
                            aria-hidden="true"
                            className="mt-0.5 size-3 shrink-0 sm:mt-0"
                        />
                        {remaining === 1
                            ? '1 more confirmation needed before activation.'
                            : `${formatNumber(remaining)} more confirmations needed before activation.`}
                    </p>
                    <div className="border-t border-yellow-200 bg-yellow-50 px-3 pt-2 pb-3 text-center sm:shrink-0 sm:border-0 sm:bg-transparent sm:p-0 dark:border-yellow-300 dark:bg-dark-900">
                        <ContactUnconfirmedButton
                            release={release}
                            unconfirmedCount={unconfirmed}
                        />
                    </div>
                </div>
            )}
        </div>
    );
}

function RemovedMilestonesWarning({ release }: ReleaseCardSectionProperties) {
    const heights = release.removed_milestone_heights;

    if (heights.length === 0) {
        return null;
    }

    const blocks = heights
        .map((height) => `block ${formatNumber(height)}`)
        .join(', ');
    const message =
        heights.length === 1
            ? `The milestone at ${blocks} was removed from the network milestones. Check whether this is intended.`
            : `The milestones at ${blocks} were removed from the network milestones. Check whether this is intended.`;

    return (
        <Tooltip>
            <TooltipTrigger asChild>
                <button
                    type="button"
                    aria-label={message}
                    className="inline-flex shrink-0 cursor-pointer rounded-xs text-yellow-600 outline-none transition-default hover:text-yellow-700 focus-visible:ring-3 focus-visible:ring-blue-600/50"
                >
                    <WarningIcon aria-hidden="true" className="size-[1em]" />
                </button>
            </TooltipTrigger>
            <TooltipContent>{message}</TooltipContent>
        </Tooltip>
    );
}

function ReleaseActivation({ release }: ReleaseCardSectionProperties) {
    if (release.activation_height === null) {
        return release.status === 'draft' ? (
            <span>
                Activation height:{' '}
                <span className="text-gray-900 dark:text-dark-50">not set</span>{' '}
                <span className="text-gray-500 dark:text-dark-500">
                    (optional)
                </span>
            </span>
        ) : (
            <span>No activation height</span>
        );
    }

    return (
        <span className="flex flex-wrap items-center gap-x-2 max-md-lg:gap-y-1">
            <span>
                Activation height:{' '}
                <span className="inline-flex items-center gap-1 text-gray-900 dark:text-dark-50">
                    block {formatNumber(release.activation_height)}
                    <RemovedMilestonesWarning release={release} />
                </span>
            </span>
            {release.activates_at !== null && (
                <>
                    <Divider />
                    <span>
                        Milestone:{' '}
                        <span className="text-gray-900 dark:text-dark-50">
                            est. {formatActivationDate(release.activates_at)}{' '}
                            UTC
                        </span>
                    </span>
                </>
            )}
        </span>
    );
}

function ReleaseDetailRow({ label, children }: ReleaseDetailRowProperties) {
    return (
        <div className="flex items-center justify-between gap-4 not-first:dashed-border-top not-first:pt-2">
            <dt>{label}</dt>
            <dd className="text-right text-gray-700 sm:text-gray-900 dark:text-dark-50">
                {children}
            </dd>
        </div>
    );
}

function ReleaseDetailRows({ release }: ReleaseCardSectionProperties) {
    return (
        <dl className="flex flex-col gap-2 text-xs leading-4 sm:text-sm sm:leading-5 md:hidden">
            <ReleaseDetailRow label="Height">
                {release.activation_height === null ? (
                    <>
                        not set
                        {release.status === 'draft' && (
                            <span className="text-gray-500 max-sm:ml-1 max-sm:text-gray-700 dark:text-dark-500">
                                {' '}
                                (optional)
                            </span>
                        )}
                    </>
                ) : (
                    <span className="inline-flex items-center gap-1">
                        <RemovedMilestonesWarning release={release} />
                        {formatNumber(release.activation_height)}
                    </span>
                )}
            </ReleaseDetailRow>
            {release.activates_at !== null && (
                <ReleaseDetailRow label="Milestone">
                    est. {formatActivationDate(release.activates_at)} UTC
                </ReleaseDetailRow>
            )}
            {release.published_at !== null && (
                <ReleaseDetailRow label="Published">
                    {formatCalendarDate(release.published_at)}
                </ReleaseDetailRow>
            )}
        </dl>
    );
}

function ContinueEditingButton({ onClick }: ContinueEditingButtonProperties) {
    return (
        <button
            type="button"
            onClick={onClick}
            className="shrink-0 cursor-pointer rounded text-sm leading-5 font-semibold text-blue-600 outline-none transition-default hover:text-blue-700 focus-visible:ring-3 focus-visible:ring-blue-600/50 dark:text-dark-blue-400 dark:hover:text-dark-blue-500"
        >
            Continue editing
        </button>
    );
}

export function AdminReleaseCard({
    release,
    onEdit,
}: AdminReleaseCardProperties) {
    const isDraft = release.status === 'draft';

    return (
        <li className="overflow-hidden rounded-lg border border-gray-300 bg-white md:rounded-xl dark:border-dark-700 dark:bg-dark-900">
            <div className="flex flex-col gap-3 px-4 py-3 md:px-6">
                <div className="flex flex-col-reverse gap-3 sm:gap-1 lg:flex-row lg:items-start lg:justify-between lg:gap-4">
                    <div className="flex min-w-0 flex-col gap-0.5">
                        <h2 className="flex min-w-0 items-center gap-2 text-sm leading-5 font-semibold text-gray-900 sm:gap-3 sm:text-lg sm:leading-7.5 dark:text-dark-50">
                            <span className="shrink-0">{release.version}</span>
                            <Divider className="h-4" />
                            <span
                                className={cn(
                                    'min-w-0 sm:truncate',
                                    release.title === null &&
                                        'text-gray-700 dark:text-dark-200',
                                )}
                            >
                                {release.title ?? 'Untitled release'}
                            </span>
                        </h2>
                        <p className="text-xs leading-4 text-gray-700 max-sm:line-clamp-2 sm:truncate sm:text-sm sm:leading-5 dark:text-dark-200">
                            {isDraft
                                ? 'Draft update. Complete the details before publishing.'
                                : release.summary}
                        </p>
                    </div>
                    <div className="flex shrink-0 items-center justify-between gap-3">
                        <div className="flex flex-wrap items-center gap-3">
                            <ReleaseTypeBadge
                                type={release.type}
                                isCompactOnMobile
                            />
                            <ReleaseStatusBadge status={release.status} />
                        </div>
                        <div className="flex items-center gap-3">
                            <Divider className="h-4 max-lg:hidden" />
                            <ReleaseActionsMenu
                                release={release}
                                onEdit={onEdit}
                            />
                        </div>
                    </div>
                </div>
                {!isDraft && <ReleaseConfirmations release={release} />}
            </div>
            <div className="border-t border-gray-300 px-4 py-2 text-sm leading-5 font-medium text-gray-700 md:px-6 dark:border-dark-700 dark:text-dark-200">
                <ReleaseDetailRows release={release} />
                {isDraft && (
                    <div className="mt-2 flex justify-end dashed-border-top pt-2 md:hidden">
                        <ContinueEditingButton onClick={onEdit} />
                    </div>
                )}
                <div className="flex items-center justify-between gap-4 max-md-lg:gap-1 max-md:hidden">
                    <ReleaseActivation release={release} />
                    {isDraft && <ContinueEditingButton onClick={onEdit} />}
                    {release.published_at !== null && (
                        <span className="shrink-0">
                            <span className="text-gray-500 dark:text-dark-500">
                                Published
                            </span>{' '}
                            {formatCalendarDate(release.published_at)}
                        </span>
                    )}
                </div>
            </div>
        </li>
    );
}
