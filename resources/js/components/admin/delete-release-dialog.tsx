import { router } from '@inertiajs/react';
import { useState } from 'react';
import { toast } from 'sonner';
import DeleteReleaseIllustration from '@/../images/delete-release.svg?react';
import UnpublishReleaseDarkIllustration from '@/../images/unpublish-release-dark.svg?react';
import { Modal } from '@/components/modal';
import { Notification } from '@/components/notification';
import { showNotificationToast } from '@/components/notification-toast';
import { Button } from '@/components/ui/button';
import { DialogClose } from '@/components/ui/dialog';
import { destroy } from '@/routes/admin/releases';
import type { AdminRelease } from '@/types';

type DeleteReleaseDialogProperties = {
    release: AdminRelease;
    open: boolean;
    onOpenChange: (open: boolean) => void;
};

const failureMessage = 'Something went wrong while deleting this release.';

export function DeleteReleaseDialog({
    release,
    open,
    onOpenChange,
}: DeleteReleaseDialogProperties) {
    const [isDeleting, setIsDeleting] = useState(false);

    const handleDelete = () => {
        router.delete(destroy(release.id).url, {
            preserveScroll: true,
            onStart: () => setIsDeleting(true),
            onFinish: () => setIsDeleting(false),
            onSuccess: () => {
                onOpenChange(false);
                showNotificationToast({
                    title: 'Release deleted',
                    message: `${release.version} has been permanently deleted.`,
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
        });
    };

    return (
        <Modal
            open={open}
            onOpenChange={onOpenChange}
            title="Delete release?"
            description={`Release ${release.version} will be permanently deleted and cannot be recovered.`}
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
                        disabled={isDeleting}
                        className="flex-1 md:flex-none"
                        onClick={handleDelete}
                    >
                        Delete release
                    </Button>
                </>
            }
        >
            <div className="flex w-full flex-col items-center gap-4">
                <DeleteReleaseIllustration
                    aria-hidden="true"
                    className="dark:hidden"
                />
                <UnpublishReleaseDarkIllustration
                    aria-hidden="true"
                    className="hidden dark:block"
                />
                <Notification
                    title="This action cannot be undone"
                    variant="warning"
                    className="w-full rounded-xl"
                >
                    All upgrade confirmations from delegates will also be
                    removed.
                </Notification>
            </div>
        </Modal>
    );
}
