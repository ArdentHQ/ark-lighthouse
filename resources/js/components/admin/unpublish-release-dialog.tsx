import { router } from '@inertiajs/react';
import * as DialogPrimitive from '@radix-ui/react-dialog';
import { useState } from 'react';
import { toast } from 'sonner';
import CloseIcon from '@/../images/icons/close.svg?react';
import UnpublishReleaseIllustration from '@/../images/unpublish-release.svg?react';
import { Notification } from '@/components/notification';
import { showNotificationToast } from '@/components/notification-toast';
import { Button } from '@/components/ui/button';
import {
    Dialog,
    DialogClose,
    DialogDescription,
    DialogOverlay,
    DialogPortal,
    DialogTitle,
} from '@/components/ui/dialog';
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
        <Dialog open={open} onOpenChange={onOpenChange}>
            <DialogPortal>
                <DialogOverlay className="bg-gray-900/10 backdrop-blur-md" />
                <DialogPrimitive.Content className="fixed inset-0 z-50 flex flex-col overflow-hidden bg-white outline-none data-[state=closed]:animate-out data-[state=closed]:fade-out-0 data-[state=open]:animate-in data-[state=open]:fade-in-0 md:inset-auto md:top-1/2 md:left-1/2 md:w-[calc(100%-2rem)] md:max-w-150 md:-translate-x-1/2 md:-translate-y-1/2 md:rounded-xl md:border md:border-gray-300">
                    <header className="flex h-12 shrink-0 items-center justify-between border-b border-gray-300 px-6 py-3">
                        <DialogTitle className="text-base leading-6 font-semibold text-gray-900">
                            Unpublish release?
                        </DialogTitle>
                        <DialogClose className="flex cursor-pointer items-center rounded p-1 text-gray-700 outline-none transition-default hover:bg-gray-200 hover:text-gray-900 focus-visible:ring-3 focus-visible:ring-blue-600/50">
                            <span className="flex size-4 items-center justify-center">
                                <CloseIcon />
                            </span>
                            <span className="sr-only">Close</span>
                        </DialogClose>
                    </header>
                    <div className="flex min-h-0 flex-1 flex-col items-center gap-3 overflow-y-auto px-6 pt-6 pb-6 md:flex-none md:pt-3">
                        <DialogDescription className="w-full text-sm leading-5 text-gray-700">
                            This release will no longer be visible to{' '}
                            {terms.plural} after you unpublish it.
                        </DialogDescription>
                        <div className="flex w-full flex-col items-center gap-4">
                            <UnpublishReleaseIllustration aria-hidden="true" />
                            <Notification
                                title="What happens next"
                                variant="warning"
                                className="w-full rounded-xl"
                            >
                                <span className="block">
                                    The release will return to Draft status and
                                    can be edited or published again later.
                                </span>
                                <span className="mt-1.5 block">
                                    Emails that were already sent cannot be
                                    recalled.
                                </span>
                            </Notification>
                        </div>
                    </div>
                    <footer className="flex h-17 shrink-0 items-center justify-end gap-2 border-t border-gray-300 px-6 py-4">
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
                    </footer>
                </DialogPrimitive.Content>
            </DialogPortal>
        </Dialog>
    );
}
