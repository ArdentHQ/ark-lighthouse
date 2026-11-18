import { useForm } from '@inertiajs/react';
import type { SubmitEvent } from 'react';
import { useId } from 'react';
import DeleteIcon from '@/../images/icons/delete.svg?react';
import WarningDiamondDark from '@/../images/warning-diamond-dark.svg?react';
import WarningDiamond from '@/../images/warning-diamond.svg?react';
import { Input } from '@/components/form/input';
import { Label } from '@/components/form/label';
import { Modal } from '@/components/modal';
import { Notification } from '@/components/notification';
import { Button } from '@/components/ui/button';
import { DialogClose } from '@/components/ui/dialog';
import { useNetworkTerms } from '@/hooks/use-network-terms';
import { destroy } from '@/routes/profile';

const CONFIRMATION_WORD = 'DELETE';

type DeleteAccountModalProperties = {
    open: boolean;
    onOpenChange: (open: boolean) => void;
};

export function DeleteAccountModal({
    open,
    onOpenChange,
}: DeleteAccountModalProperties) {
    const terms = useNetworkTerms();
    const fieldId = useId();
    const form = useForm({ confirmation: '' });

    const canSubmit =
        form.data.confirmation === CONFIRMATION_WORD && !form.processing;

    const handleOpenChange = (isOpen: boolean) => {
        if (!isOpen) {
            form.reset();
            form.clearErrors();
        }

        onOpenChange(isOpen);
    };

    const handleSubmit = (event: SubmitEvent<HTMLFormElement>) => {
        event.preventDefault();

        form.submit(destroy(), { preserveState: true });
    };

    return (
        <Modal
            open={open}
            onOpenChange={handleOpenChange}
            title="Delete Account"
            description="Permanently delete your account and all associated personal data. This action cannot be undone."
            onSubmit={handleSubmit}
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
                        type="submit"
                        variant="destructive"
                        disabled={!canSubmit}
                        className="flex-1 md:flex-none"
                    >
                        <DeleteIcon aria-hidden="true" />
                        Delete Account
                    </Button>
                </>
            }
        >
            <div className="flex flex-col gap-3">
                <div className="flex flex-col items-center gap-4">
                    <WarningDiamond
                        aria-hidden="true"
                        className="dark:hidden"
                    />
                    <WarningDiamondDark
                        aria-hidden="true"
                        className="hidden dark:block"
                    />
                    <Notification
                        variant="warning"
                        title="What happens when you delete your account?"
                        className="w-full rounded-xl"
                    >
                        Your account will be permanently deleted. Your{' '}
                        {terms.plural} will be unclaimed unless another account
                        has claimed them too.
                    </Notification>
                </div>
                <div className="flex flex-col gap-1">
                    <Label htmlFor={`${fieldId}-confirmation`}>
                        Type {CONFIRMATION_WORD} to confirm
                    </Label>
                    <Input
                        id={`${fieldId}-confirmation`}
                        autoComplete="off"
                        value={form.data.confirmation}
                        onChange={(event) =>
                            form.setData('confirmation', event.target.value)
                        }
                        placeholder={CONFIRMATION_WORD}
                        error={form.errors.confirmation}
                    />
                </div>
            </div>
        </Modal>
    );
}
