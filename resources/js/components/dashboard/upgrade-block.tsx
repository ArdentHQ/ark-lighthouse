import { router } from '@inertiajs/react';
import { useState } from 'react';
import ExternalLinkIcon from '@/../images/icons/external-link.svg?react';
import type { ConfirmationMode } from '@/components/dashboard/upgrade-confirmation-row';
import { UpgradeConfirmationRow } from '@/components/dashboard/upgrade-confirmation-row';
import {
    SAVE_FAILED_TOAST,
    confirmedToast,
    removedToast,
} from '@/components/dashboard/upgrade-confirmation-toasts';
import { delegateName } from '@/components/delegates/delegate-name';
import { Divider } from '@/components/divider';
import { showNotificationToast } from '@/components/notification-toast';
import { ReleaseTypeBadge } from '@/components/release-type-badge';
import { Button } from '@/components/ui/button';
import { useNetworkTerms } from '@/hooks/use-network-terms';
import { formatActivationDate, formatTimeUntil } from '@/lib/dates';
import { cn } from '@/lib/utils';
import type {
    MilestoneActivation,
    ReleaseType,
    UpgradeDelegate,
} from '@/types';
import ReleaseUpgradeController from '@/actions/App/Http/Controllers/ReleaseUpgradeController';

export type UpgradeBlockRelease = {
    version: string;
    title: string;
    type: ReleaseType;
    githubUrl: string;
    notesHtml: string;
    changelogHtml: string;
};

type UpgradeBlockProperties = {
    release: UpgradeBlockRelease;
    activation: MilestoneActivation | null;
    delegates: UpgradeDelegate[];
    /** Saves the confirmations for this release. Without it the block is a read-only preview. */
    releaseId?: number;
};

type ReleaseSummaryProperties = {
    release: UpgradeBlockRelease;
    activation: MilestoneActivation | null;
};

type UpgradeConfirmationsProperties = {
    delegates: UpgradeDelegate[];
    releaseId?: number;
};

function ReleaseSummary({ release, activation }: ReleaseSummaryProperties) {
    const [renderedAt] = useState(() => Date.now());
    const isMilestoneBound = activation !== null || release.type !== 'regular';

    return (
        <div className="rounded-t-lg rounded-b-xs bg-white dark:bg-dark-900">
            <div className="flex flex-col gap-1.5 p-3 text-sm leading-5 font-semibold text-gray-900 sm:hidden dark:text-dark-50">
                <div className="flex items-center justify-between gap-2">
                    <span>{release.version}</span>
                    <ReleaseTypeBadge type={release.type} />
                </div>
                <div className="flex flex-col gap-2">
                    <h2 className="dashed-border-top pt-2">{release.title}</h2>
                    {!isMilestoneBound && (
                        <p className="dashed-border-top pt-2 text-xs leading-4 font-medium text-gray-700 dark:text-dark-200">
                            Not milestone-bound
                        </p>
                    )}
                    {activation !== null && (
                        <dl className="flex flex-col gap-2 text-xs leading-4 font-medium text-gray-700 dark:text-dark-200">
                            <div
                                className={cn(
                                    'dashed-border-top pt-2',
                                    'flex justify-between gap-2',
                                )}
                            >
                                <dt>Activates in</dt>
                                <dd className="flex items-center gap-1.5">
                                    est.{' '}
                                    {formatActivationDate(
                                        activation.activatesAt,
                                    )}{' '}
                                    UTC
                                    <Divider />
                                    {formatTimeUntil(
                                        activation.activatesAt,
                                        renderedAt,
                                    )}
                                </dd>
                            </div>
                            <div
                                className={cn(
                                    'dashed-border-top pt-2',
                                    'flex justify-between gap-2',
                                )}
                            >
                                <dt>Height</dt>
                                <dd>
                                    {activation.height.toLocaleString('en-US')}
                                </dd>
                            </div>
                        </dl>
                    )}
                </div>
            </div>
            <div className="hidden flex-col items-start gap-2 px-4 py-3 sm:flex md-lg:flex-row md-lg:items-end md-lg:justify-between">
                <h2 className="flex items-center gap-3 text-xl leading-8 font-semibold text-gray-900 dark:text-dark-50">
                    {release.version}
                    <Divider className="h-6" />
                    {release.title}
                </h2>
                {!isMilestoneBound && (
                    <span className="text-sm leading-5 font-medium text-gray-700 dark:text-dark-200">
                        Not milestone-bound
                    </span>
                )}
                {activation !== null && (
                    <span className="flex text-xs leading-4 font-semibold">
                        <span className="rounded-l border border-gray-300 bg-gray-200 px-2 py-0.75 text-gray-700 dark:border-dark-700 dark:bg-dark-800 dark:text-dark-200">
                            Activates in
                        </span>
                        <span className="flex items-center gap-2 rounded-r border-y border-r border-gray-300 bg-gray-50 px-2 py-0.75 text-gray-700 dark:border-dark-700 dark:bg-dark-900 dark:text-dark-200">
                            <span className="text-gray-900 dark:text-dark-50">
                                {formatTimeUntil(
                                    activation.activatesAt,
                                    renderedAt,
                                )}
                            </span>
                            <Divider />
                            Height {activation.height.toLocaleString('en-US')}
                            <Divider />
                            est. {formatActivationDate(
                                activation.activatesAt,
                            )}{' '}
                            UTC
                        </span>
                    </span>
                )}
            </div>
        </div>
    );
}

/**
 * The delegates to mark as updated, and a mode to take back confirmations
 * made by mistake.
 */
function UpgradeConfirmations({
    delegates,
    releaseId,
}: UpgradeConfirmationsProperties) {
    const terms = useNetworkTerms();
    const [mode, setMode] = useState<ConfirmationMode>('confirm');
    const [selectedAddresses, setSelectedAddresses] = useState<string[]>([]);
    const [isSaving, setIsSaving] = useState(false);

    const updatedCount = delegates.filter(
        (delegate) => delegate.isUpdated,
    ).length;
    const hasSelection = selectedAddresses.length > 0;
    const canSave = releaseId !== undefined && hasSelection && !isSaving;

    const handleToggle = (address: string) => {
        setSelectedAddresses((addresses) =>
            addresses.includes(address)
                ? addresses.filter((selected) => selected !== address)
                : [...addresses, address],
        );
    };

    const handleChangeMode = (nextMode: ConfirmationMode) => {
        setMode(nextMode);
        setSelectedAddresses([]);
    };

    const handleFailure = () => {
        showNotificationToast(SAVE_FAILED_TOAST);

        return false;
    };

    const handleSave = () => {
        if (releaseId === undefined || !hasSelection) {
            return;
        }

        const addresses = selectedAddresses;
        const usernames = delegates
            .filter((delegate) => addresses.includes(delegate.address))
            .map(delegateName);
        const route =
            mode === 'confirm'
                ? ReleaseUpgradeController.store(releaseId)
                : ReleaseUpgradeController.destroy(releaseId);
        const toast =
            mode === 'confirm'
                ? confirmedToast(
                      terms,
                      usernames,
                      updatedCount + addresses.length === delegates.length,
                      delegates.length,
                  )
                : removedToast(terms, usernames);

        setIsSaving(true);

        router.visit(route.url, {
            method: route.method,
            data: { delegates: addresses },
            preserveScroll: true,
            preserveState: true,
            onSuccess: () => {
                handleChangeMode('confirm');
                showNotificationToast({ ...toast, variant: 'success' });
            },
            onError: handleFailure,
            onHttpException: handleFailure,
            onNetworkError: handleFailure,
            onFinish: () => setIsSaving(false),
        });
    };

    return (
        <div className="flex flex-col gap-3 rounded-t-xs rounded-b-lg bg-white px-4 py-3 sm:px-2 dark:bg-dark-900">
            <div className="flex flex-col gap-2">
                <div className="flex flex-col gap-1 text-sm leading-5 text-gray-700 sm:flex-row sm:items-end sm:justify-between sm:gap-2 sm:px-3 dark:text-dark-200">
                    <span className="font-semibold">
                        {mode === 'confirm'
                            ? `Mark your ${terms.plural} as updated`
                            : 'Edit update confirmations'}
                    </span>
                    {mode === 'confirm' ? (
                        <span className="flex items-center gap-2 font-medium">
                            {updatedCount} of {delegates.length} updated
                            {updatedCount > 0 && releaseId !== undefined && (
                                <>
                                    <Divider />
                                    <button
                                        type="button"
                                        onClick={() =>
                                            handleChangeMode('remove')
                                        }
                                        className="cursor-pointer rounded font-semibold text-blue-600 outline-none hover:text-blue-700 focus-visible:ring-3 focus-visible:ring-blue-600/50 dark:text-dark-blue-400 dark:hover:text-dark-blue-300"
                                    >
                                        Edit confirmations
                                    </button>
                                </>
                            )}
                        </span>
                    ) : (
                        <span className="font-medium">
                            Select the confirmations you want to remove.
                        </span>
                    )}
                </div>
                <ul className="flex flex-col gap-1">
                    {delegates.map((delegate) => (
                        <UpgradeConfirmationRow
                            key={delegate.address}
                            delegate={delegate}
                            mode={mode}
                            isSelected={selectedAddresses.includes(
                                delegate.address,
                            )}
                            isDisabled={
                                isSaving ||
                                (mode === 'confirm'
                                    ? delegate.isUpdated
                                    : !delegate.isUpdated)
                            }
                            onToggle={handleToggle}
                        />
                    ))}
                </ul>
            </div>
            <div className="flex gap-2 sm:justify-end sm:px-2.75">
                {mode === 'confirm' ? (
                    <Button
                        variant="primary"
                        disabled={!canSave}
                        onClick={handleSave}
                        className="w-full sm:w-auto"
                    >
                        {hasSelection ? 'Save changes' : 'Mark as updated'}
                    </Button>
                ) : (
                    <>
                        <Button
                            variant="secondary"
                            disabled={isSaving}
                            onClick={() => handleChangeMode('confirm')}
                            className="flex-1 sm:flex-none"
                        >
                            Cancel
                        </Button>
                        <Button
                            variant="primary"
                            disabled={!canSave}
                            onClick={handleSave}
                            className="flex-1 sm:flex-none"
                        >
                            {selectedAddresses.length > 1
                                ? 'Remove confirmations'
                                : 'Remove confirmation'}
                        </Button>
                    </>
                )}
            </div>
        </div>
    );
}

export function UpgradeBlock({
    release,
    activation,
    delegates,
    releaseId,
}: UpgradeBlockProperties) {
    const terms = useNetworkTerms();
    const notUpdatedCount = delegates.filter(
        (delegate) => !delegate.isUpdated,
    ).length;
    const allUpdated = notUpdatedCount === 0;
    const isNetworkUpgrade = release.type === 'network_upgrade';

    return (
        <section
            className={cn(
                'flex flex-col gap-2 px-2 pt-3 pb-2 md:rounded-xl',
                isNetworkUpgrade ? 'bg-blue-100' : 'bg-gray-200',
                'dark:bg-dark-950',
            )}
        >
            <header className="flex items-end justify-between gap-2 px-4 sm:px-3.75 md-lg:items-center">
                <p className="flex flex-col text-sm leading-5 md-lg:flex-row md-lg:items-center md-lg:gap-2">
                    <span
                        className={cn(
                            'font-semibold',
                            isNetworkUpgrade
                                ? 'text-blue-900'
                                : 'text-gray-900',
                            'dark:text-dark-200',
                        )}
                    >
                        {allUpdated
                            ? `All your ${terms.plural} have been marked as updated`
                            : notUpdatedCount === 1
                              ? `1 of your ${terms.plural} hasn't been marked as updated`
                              : `${notUpdatedCount} of your ${terms.plural} haven't been marked as updated`}
                    </span>
                    {!allUpdated && (
                        <>
                            <Divider
                                className={cn(
                                    'hidden md-lg:block',
                                    isNetworkUpgrade
                                        ? 'bg-blue-200'
                                        : 'bg-gray-300',
                                    'dark:bg-dark-200',
                                )}
                            />
                            <span className="font-medium text-gray-700 dark:text-dark-200">
                                {isNetworkUpgrade
                                    ? 'Update each node, then mark it below.'
                                    : 'Older version detected. Update when convenient.'}
                            </span>
                        </>
                    )}
                </p>
                <span className="hidden shrink-0 sm:flex">
                    <ReleaseTypeBadge type={release.type} />
                </span>
            </header>
            <div className="flex flex-col gap-0.5">
                <ReleaseSummary release={release} activation={activation} />
                <div className="flex flex-col gap-3 rounded-xs bg-white px-2 pt-2 pb-3 text-sm leading-5 dark:bg-dark-900">
                    <div className="flex flex-col gap-0.5 rounded bg-gray-200 px-3 py-2 dark:bg-dark-800">
                        <p className="font-semibold text-gray-900 dark:text-dark-50">
                            From the {terms.software} team:
                        </p>
                        <div
                            className="markdown-content font-medium text-gray-700 dark:text-dark-200"
                            dangerouslySetInnerHTML={{
                                __html: release.notesHtml,
                            }}
                        />
                    </div>
                    <div className="flex flex-col gap-2 pl-3">
                        <div
                            className="markdown-content text-gray-700 dark:text-dark-200"
                            dangerouslySetInnerHTML={{
                                __html: release.changelogHtml,
                            }}
                        />
                        <a
                            href={release.githubUrl}
                            target="_blank"
                            rel="noreferrer"
                            className="flex w-fit items-center gap-2 rounded font-semibold text-blue-600 outline-none hover:text-blue-700 focus-visible:ring-3 focus-visible:ring-blue-600/50 dark:text-dark-blue-400 dark:hover:text-dark-blue-300"
                        >
                            <span className="sm:hidden">
                                Full release on GitHub
                            </span>
                            <span className="hidden sm:inline">
                                Full release notes and binaries on GitHub
                            </span>
                            <ExternalLinkIcon
                                aria-hidden="true"
                                className="size-3 text-gray-500 dark:text-dark-500"
                            />
                        </a>
                    </div>
                </div>
                <UpgradeConfirmations
                    delegates={delegates}
                    releaseId={releaseId}
                />
            </div>
        </section>
    );
}
