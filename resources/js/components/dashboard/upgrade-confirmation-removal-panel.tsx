import { router } from '@inertiajs/react';
import { useState } from 'react';
import type { ReactNode } from 'react';
import { UpdateStatusBadge } from '@/components/dashboard/update-status-badge';
import { UpgradeConfirmationRow } from '@/components/dashboard/upgrade-confirmation-row';
import {
    SAVE_FAILED_TOAST,
    removedToast,
} from '@/components/dashboard/upgrade-confirmation-toasts';
import { delegateName } from '@/components/delegates/delegate-name';
import { Divider } from '@/components/divider';
import { ExternalLink } from '@/components/external-link';
import { showNotificationToast } from '@/components/notification-toast';
import { SidePanel } from '@/components/side-panel';
import { Button } from '@/components/ui/button';
import { SheetClose } from '@/components/ui/sheet';
import { useNetworkTerms } from '@/hooks/use-network-terms';
import { formatCalendarDate } from '@/lib/dates';
import { capitalise } from '@/lib/utils';
import type { ConfirmedUpgrade } from '@/types';
import ReleaseUpgradeController from '@/actions/App/Http/Controllers/ReleaseUpgradeController';

type UpgradeConfirmationRemovalPanelProperties = {
    upgrade: ConfirmedUpgrade | null;
    isOpen: boolean;
    onClose: () => void;
};

type RemovalPanelProperties = {
    upgrade: ConfirmedUpgrade;
    isOpen: boolean;
    onClose: () => void;
};

type ConfirmedReleaseSummaryProperties = {
    upgrade: ConfirmedUpgrade;
};

type ReleaseDetailProperties = {
    label: string;
    children: ReactNode;
};

/**
 * Lets the user take back the confirmations their delegates made for the
 * latest release.
 */
export function UpgradeConfirmationRemovalPanel({
    upgrade,
    isOpen,
    onClose,
}: UpgradeConfirmationRemovalPanelProperties) {
    // Keeps the upgrade rendered while the panel slides out, since removing a
    // confirmation clears it from the page props.
    const [renderedUpgrade, setRenderedUpgrade] =
        useState<ConfirmedUpgrade | null>(null);

    if (upgrade !== null && upgrade !== renderedUpgrade) {
        setRenderedUpgrade(upgrade);
    }

    if (renderedUpgrade === null) {
        return null;
    }

    return (
        <RemovalPanel
            upgrade={renderedUpgrade}
            isOpen={isOpen && upgrade !== null}
            onClose={onClose}
        />
    );
}

function RemovalPanel({ upgrade, isOpen, onClose }: RemovalPanelProperties) {
    const terms = useNetworkTerms();
    const [selectedAddresses, setSelectedAddresses] = useState<string[]>([]);
    const [isSaving, setIsSaving] = useState(false);

    const selectedCount = selectedAddresses.length;

    const handleClose = () => {
        setSelectedAddresses([]);
        onClose();
    };

    const handleOpenChange = (open: boolean) => {
        if (!open) {
            handleClose();
        }
    };

    const handleToggle = (address: string) => {
        setSelectedAddresses((addresses) =>
            addresses.includes(address)
                ? addresses.filter((selected) => selected !== address)
                : [...addresses, address],
        );
    };

    const handleFailure = () => {
        showNotificationToast(SAVE_FAILED_TOAST);

        return false;
    };

    const handleRemove = () => {
        if (selectedCount === 0) {
            return;
        }

        const addresses = selectedAddresses;
        const usernames = upgrade.delegates
            .filter((delegate) => addresses.includes(delegate.address))
            .map(delegateName);
        const route = ReleaseUpgradeController.destroy(upgrade.release.id);

        setIsSaving(true);

        router.visit(route.url, {
            method: route.method,
            data: { delegates: addresses },
            preserveScroll: true,
            preserveState: true,
            onSuccess: () => {
                handleClose();
                showNotificationToast({
                    ...removedToast(terms, usernames),
                    variant: 'success',
                });
            },
            onError: handleFailure,
            onHttpException: handleFailure,
            onNetworkError: handleFailure,
            onFinish: () => setIsSaving(false),
        });
    };

    return (
        <SidePanel
            open={isOpen}
            onOpenChange={handleOpenChange}
            title="Remove update confirmation"
            bodyClassName="pt-4"
            footer={
                <>
                    <SheetClose asChild>
                        <Button
                            type="button"
                            variant="secondary"
                            disabled={isSaving}
                            className="max-sm:flex-1"
                        >
                            Cancel
                        </Button>
                    </SheetClose>
                    <Button
                        type="button"
                        variant="primary"
                        disabled={selectedCount === 0 || isSaving}
                        onClick={handleRemove}
                        className="max-sm:flex-1"
                    >
                        {selectedCount === 0
                            ? 'Remove confirmation'
                            : `Remove ${selectedCount} ${selectedCount === 1 ? 'confirmation' : 'confirmations'}`}
                    </Button>
                </>
            }
        >
            <div className="flex flex-col gap-3 px-6">
                <ConfirmedReleaseSummary upgrade={upgrade} />
                <section
                    aria-label={`${capitalise(terms.plural)} marked as updated`}
                    className="flex flex-col gap-3 rounded-xl border border-gray-300 p-2 pt-3 dark:border-dark-700"
                >
                    <p className="px-2 text-sm leading-5 text-gray-700 dark:text-dark-200">
                        Select the confirmations you want to remove. These{' '}
                        {terms.plural} will show as not confirmed and will get
                        upgrade reminders again.
                    </p>
                    <ul className="flex flex-col gap-1">
                        {upgrade.delegates.map((delegate) => (
                            <UpgradeConfirmationRow
                                key={delegate.address}
                                delegate={delegate}
                                mode="remove"
                                isSelected={selectedAddresses.includes(
                                    delegate.address,
                                )}
                                isDisabled={isSaving}
                                onToggle={handleToggle}
                                className="rounded-lg"
                            />
                        ))}
                    </ul>
                </section>
            </div>
        </SidePanel>
    );
}

function ConfirmedReleaseSummary({
    upgrade,
}: ConfirmedReleaseSummaryProperties) {
    const [renderedAt] = useState(() => Date.now());
    const { release, activation } = upgrade;
    const isActivated =
        activation !== null && Date.parse(activation.activatesAt) <= renderedAt;

    return (
        <section
            aria-label="Release"
            className="flex flex-col overflow-hidden rounded-xl border border-gray-300 dark:border-dark-700"
        >
            <div className="flex flex-col gap-2 p-2 pb-4">
                <h3 className="flex items-center gap-3 rounded-lg border border-gray-200 bg-linear-to-l from-white from-35% to-gray-200 to-97% px-3 py-1 text-sm leading-5 font-semibold text-gray-900 dark:border-dark-700 dark:bg-dark-800 dark:bg-none dark:text-dark-50">
                    {release.version}
                    {release.title !== null && (
                        <>
                            <Divider className="h-4" />
                            {release.title}
                        </>
                    )}
                </h3>
                <dl className="flex flex-col gap-2 px-4">
                    <ReleaseDetail label="Status">
                        <UpdateStatusBadge
                            isUpdated
                            updatedLabel="Update complete"
                        />
                    </ReleaseDetail>
                    {activation === null ? (
                        <ReleaseDetail label="Milestone">
                            <span className="text-gray-500 dark:text-dark-500">
                                Not assigned
                            </span>
                        </ReleaseDetail>
                    ) : (
                        <>
                            <ReleaseDetail label="Activation height">
                                {activation.height.toLocaleString('en-US')}
                            </ReleaseDetail>
                            <ReleaseDetail
                                label={isActivated ? 'Activated' : 'Activates'}
                            >
                                {isActivated ? '' : 'est. '}
                                {formatCalendarDate(activation.activatesAt)}
                            </ReleaseDetail>
                        </>
                    )}
                </dl>
            </div>
            {release.githubUrl !== null && (
                <div className="flex justify-end bg-gray-100 px-6 pt-2 pb-3 dark:bg-dark-800">
                    <ExternalLink href={release.githubUrl}>
                        View release details
                    </ExternalLink>
                </div>
            )}
        </section>
    );
}

function ReleaseDetail({ label, children }: ReleaseDetailProperties) {
    return (
        <div className="flex items-center justify-between gap-13 text-sm leading-5">
            <dt className="text-gray-700 dark:text-dark-200">{label}</dt>
            <dd className="flex font-semibold text-gray-900 dark:text-dark-50">
                {children}
            </dd>
        </div>
    );
}
