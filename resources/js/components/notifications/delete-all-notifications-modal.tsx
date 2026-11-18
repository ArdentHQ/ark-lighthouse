import { useState } from 'react';
import DeleteIcon from '@/../images/icons/delete.svg?react';
import WarningDiamondDark from '@/../images/warning-diamond-dark.svg?react';
import WarningDiamond from '@/../images/warning-diamond.svg?react';
import { Modal } from '@/components/modal';
import { Notification } from '@/components/notification';
import { Button } from '@/components/ui/button';
import { DialogClose } from '@/components/ui/dialog';
import { formatNumber } from '@/lib/utils';

type DeleteAllNotificationsModalProperties = {
    open: boolean;
    onOpenChange: (open: boolean) => void;
    count: number;
    /** Resolves to whether the notifications were deleted. */
    onConfirm: () => Promise<boolean>;
};

export function DeleteAllNotificationsModal({
    open,
    onOpenChange,
    count,
    onConfirm,
}: DeleteAllNotificationsModalProperties) {
    const [isDeleting, setIsDeleting] = useState(false);

    const handleConfirm = async () => {
        setIsDeleting(true);

        const isDeleted = await onConfirm();

        setIsDeleting(false);

        if (isDeleted) {
            onOpenChange(false);
        }
    };

    return (
        <Modal
            open={open}
            onOpenChange={onOpenChange}
            title="Delete all notifications?"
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
                        onClick={() => void handleConfirm()}
                        className="flex-1 md:flex-none"
                    >
                        <DeleteIcon aria-hidden="true" />
                        Delete All
                    </Button>
                </>
            }
        >
            <div className="flex flex-col items-center gap-4">
                <WarningDiamond aria-hidden="true" className="dark:hidden" />
                <WarningDiamondDark
                    aria-hidden="true"
                    className="hidden dark:block"
                />
                <Notification
                    variant="warning"
                    title={`You're about to delete ${formatNumber(count)} ${count === 1 ? 'notification' : 'notifications'}.`}
                    className="w-full rounded-xl"
                >
                    All notifications will be permanently removed from your
                    history. This action cannot be undone.
                </Notification>
            </div>
        </Modal>
    );
}
