import { router } from '@inertiajs/react';
import { useState } from 'react';
import { toast } from 'sonner';
import UnpublishReleaseDarkIllustration from '@/../images/unpublish-release-dark.svg?react';
import UnpublishReleaseIllustration from '@/../images/unpublish-release.svg?react';
import { Modal } from '@/components/modal';
import { Notification } from '@/components/notification';
import { showNotificationToast } from '@/components/notification-toast';
import { Button } from '@/components/ui/button';
import { DialogClose } from '@/components/ui/dialog';
import { useNetworkTerms } from '@/hooks/use-network-terms';
import { unpublish } from '@/routes/admin/releases';
import type { AdminRelease } from '@/types';

type UnpublishReleaseDialogProperties = {
    release: AdminRelease;
    open: boolean;
    onOpenChange: (open: boolean) => void;
};

const failureMessage = 'Something went wrong while unpublishing this release.';

export function UnpublishReleaseDialog({
    release,
    open,
    onOpenChange,
}: UnpublishReleaseDialogProperties) {
    const terms = useNetworkTerms();
    const [isUnpublishing, setIsUnpublishing] = useState(false);

    const handleUnpublish = () => {
        router.post(
            unpublish(release.id),
            {},
            {
                preserveScroll: true,
                onStart: () => setIsUnpublishing(true),
                onFinish: () => setIsUnpublishing(false),
                onSuccess: () => {
                    onOpenChange(false);
                    showNotificationToast({
                        title: 'Release unpublished',
                        message: `${terms.software} ${release.version} is now a draft and is no longer visible to ${terms.plural}.`,
                        variant: 'success',
                    });
                },
                onHttpException: () => {
                    toast.error(failureMessage);

                    return false;
                },
                onNetworkError: () => {
                    toast.error(failureMessage);

                    return false;
                },
            },
        );
    };

    return (
        <Modal
            open={open}
            onOpenChange={onOpenChange}
            title="Unpublish release?"
            description={`This release will no longer be visible to ${terms.plural} after you unpublish it.`}
            footer={
                <>
                    <DialogClose asChild>
                        <Button
                            type="button"
                            variant="secondary"
                            className="flex-1 md:flex-none"
                        >
                            Cancel
                        </Button>
                    </DialogClose>
                    <Button
                        type="button"
                        variant="destructive"
                        disabled={isUnpublishing}
                        className="flex-1 md:flex-none"
                        onClick={handleUnpublish}
                    >
                        Unpublish release
                    </Button>
                </>
            }
        >
            <div className="flex w-full flex-col items-center gap-4">
                <UnpublishReleaseIllustration
                    aria-hidden="true"
                    className="dark:hidden"
                />
                <UnpublishReleaseDarkIllustration
                    aria-hidden="true"
                    className="hidden dark:block"
                />
                <Notification
                    title="What happens next"
                    variant="warning"
                    className="w-full rounded-xl"
                >
                    <span className="block">
                        The release will return to Draft status and can be
                        edited or published again later.
                    </span>
                    <span className="mt-1.5 block">
                        Emails that were already sent cannot be recalled.
                    </span>
                </Notification>
            </div>
        </Modal>
    );
}
