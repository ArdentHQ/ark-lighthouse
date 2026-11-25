import { router, usePage } from '@inertiajs/react';
import { useState } from 'react';
import { DelegateDetailList } from '@/components/delegates/delegate-detail-list';
import { delegateName } from '@/components/delegates/delegate-name';
import { Notification } from '@/components/notification';
import { showNotificationToast } from '@/components/notification-toast';
import { SidePanel } from '@/components/side-panel';
import { Button } from '@/components/ui/button';
import { SheetClose } from '@/components/ui/sheet';
import { useNetworkTerms } from '@/hooks/use-network-terms';
import { capitalise } from '@/lib/utils';
import { destroy } from '@/routes/delegates/claim';
import type { Delegate } from '@/types';

type UnclaimableDelegate = Pick<
    Delegate,
    'username' | 'address' | 'rank' | 'status'
>;

type DelegateUnclaimPanelProperties = {
    delegate: UnclaimableDelegate | null;
    onClose: () => void;
};

type RenderedUnclaim = {
    delegate: UnclaimableDelegate;
    isLastDelegate: boolean;
};

type UnclaimPanelProperties = RenderedUnclaim & {
    isOpen: boolean;
    onClose: () => void;
};

type UnclaimNoticeProperties = {
    name: string;
};

/**
 * Asks the user to confirm unclaiming one of their delegates, warning them
 * when it is the last one on their account.
 */
export function DelegateUnclaimPanel({
    delegate,
    onClose,
}: DelegateUnclaimPanelProperties) {
    const { auth } = usePage().props;
    // Keeps the last unclaim rendered while the panel slides out, so its
    // content doesn't switch once the delegate count drops.
    const [renderedUnclaim, setRenderedUnclaim] =
        useState<RenderedUnclaim | null>(null);

    if (delegate !== null && delegate !== renderedUnclaim?.delegate) {
        setRenderedUnclaim({
            delegate,
            isLastDelegate: auth.delegatesCount <= 1,
        });
    }

    if (renderedUnclaim === null) {
        return null;
    }

    return (
        <UnclaimPanel
            key={renderedUnclaim.delegate.address}
            delegate={renderedUnclaim.delegate}
            isLastDelegate={renderedUnclaim.isLastDelegate}
            isOpen={delegate !== null}
            onClose={onClose}
        />
    );
}

function UnclaimPanel({
    delegate,
    isLastDelegate,
    isOpen,
    onClose,
}: UnclaimPanelProperties) {
    const terms = useNetworkTerms();
    const [isUnclaiming, setIsUnclaiming] = useState(false);

    const handleOpenChange = (open: boolean) => {
        if (!open) {
            onClose();
        }
    };

    const handleFailure = () => {
        showNotificationToast({
            title: `Couldn't unclaim ${terms.singular}`,
            message: `${delegateName(delegate)} is still linked to your account. Please try again.`,
            variant: 'error',
        });

        return false;
    };

    const handleUnclaim = () => {
        router.delete(destroy(delegate.address), {
            preserveScroll: true,
            onStart: () => setIsUnclaiming(true),
            onFinish: () => setIsUnclaiming(false),
            onSuccess: onClose,
            onHttpException: handleFailure,
            onNetworkError: handleFailure,
        });
    };

    return (
        <SidePanel
            open={isOpen}
            onOpenChange={handleOpenChange}
            title={
                isLastDelegate
                    ? `Unclaim ${delegateName(delegate)}?`
                    : `Unclaim ${terms.singular}?`
            }
            description={
                isLastDelegate
                    ? `This is the last ${terms.singular} on your account. Once it's unclaimed, you won't get any release or ${terms.singular} alerts.`
                    : `You'll no longer track this ${terms.singular} from your account.`
            }
            footer={
                <>
                    <SheetClose asChild>
                        <Button
                            type="button"
                            variant="secondary"
                            className="max-sm:flex-1"
                        >
                            Cancel
                        </Button>
                    </SheetClose>
                    <Button
                        type="button"
                        variant="destructive"
                        disabled={isUnclaiming}
                        onClick={handleUnclaim}
                        className="max-sm:flex-1"
                    >
                        Unclaim {terms.singular}
                    </Button>
                </>
            }
        >
            <div className="flex flex-col gap-3 px-6">
                {isLastDelegate ? (
                    <>
                        <DelegateDetailList
                            delegate={delegate}
                            className="rounded-lg border sm:rounded-xl"
                        />
                        <LastDelegateNotice name={delegateName(delegate)} />
                    </>
                ) : (
                    <>
                        <section
                            aria-label={capitalise(terms.singular)}
                            className="flex flex-col"
                        >
                            <DelegateDetailList
                                delegate={delegate}
                                className="rounded-t-lg border-x border-t sm:rounded-t-xl"
                            />
                            <div className="flex items-start justify-between gap-4 rounded-b-lg border-x border-b border-gray-300 bg-gray-100 px-4 pt-2 pb-3 text-sm leading-5 font-medium text-gray-700 sm:rounded-b-xl dark:border-dark-700 dark:bg-dark-800 dark:text-dark-200">
                                Claimed by
                                <span className="rounded border border-gray-300 bg-white px-2 py-0.5 text-xs leading-4 font-semibold dark:border-dark-700 dark:bg-dark-950 dark:text-dark-50">
                                    You
                                </span>
                            </div>
                        </section>
                        <Notification
                            title="What happens next"
                            variant="info"
                            className="overflow-hidden rounded-lg"
                        >
                            <ul className="list-disc ps-4.5">
                                <li>
                                    You'll stop receiving notifications, update
                                    reminders, and missed block alerts for this{' '}
                                    {terms.singular}.
                                </li>
                                <li>
                                    The {terms.singular} and its node on the ARK
                                    network won't be affected.
                                </li>
                                <li>You can claim it again anytime.</li>
                            </ul>
                        </Notification>
                    </>
                )}
            </div>
        </SidePanel>
    );
}

function LastDelegateNotice({ name }: UnclaimNoticeProperties) {
    const terms = useNetworkTerms();

    return (
        <>
            <Notification
                title={`Your account will have no ${terms.plural}`}
                variant="warning"
                className="overflow-hidden rounded-xl"
            >
                <p className="mb-1.5">You'll stop receiving:</p>
                <ul className="mb-1.5 list-disc ps-4.5">
                    <li>Release notices and upgrade reminders</li>
                    <li>Missed block alerts</li>
                </ul>
                <p>
                    Your account stays active. Claim a {terms.singular} again
                    anytime to turn these back on.
                </p>
            </Notification>
            <Notification
                title="Information"
                variant="info"
                className="overflow-hidden rounded-lg"
            >
                This only changes your ARKLighthouse account. {name} and its
                node keep running on the ARK network as normal.
            </Notification>
        </>
    );
}
