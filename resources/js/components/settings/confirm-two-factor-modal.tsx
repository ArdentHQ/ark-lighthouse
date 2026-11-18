import { useForm } from '@inertiajs/react';
import type { SubmitEvent } from 'react';
import { useId } from 'react';
import { FieldErrorHint } from '@/components/form/field-error-hint';
import { Label } from '@/components/form/label';
import { Modal } from '@/components/modal';
import { TwoFactorCodeInput } from '@/components/settings/two-factor-code-input';
import { Button } from '@/components/ui/button';
import { DialogClose } from '@/components/ui/dialog';
import { OTP_MAX_LENGTH } from '@/hooks/use-two-factor-auth';
import { confirmAccess } from '@/routes/two-factor';

type ConfirmTwoFactorModalProperties = {
    open: boolean;
    onOpenChange: (open: boolean) => void;
};

/**
 * Asks for a code from the authenticator app before a sensitive setting can
 * be changed. The page reloads with the setting unlocked once it succeeds.
 */
export function ConfirmTwoFactorModal({
    open,
    onOpenChange,
}: ConfirmTwoFactorModalProperties) {
    const codeId = useId();
    const form = useForm({ code: '' });

    const canSubmit =
        form.data.code.length === OTP_MAX_LENGTH && !form.processing;

    const handleOpenChange = (isOpen: boolean) => {
        if (!isOpen) {
            form.reset();
            form.clearErrors();
        }

        onOpenChange(isOpen);
    };

    const handleSubmit = (event: SubmitEvent<HTMLFormElement>) => {
        event.preventDefault();

        form.submit(confirmAccess(), {
            preserveScroll: true,
            preserveState: true,
            onSuccess: () => form.reset(),
            onError: () => form.reset('code'),
        });
    };

    return (
        <Modal
            open={open}
            onOpenChange={handleOpenChange}
            title="Verify It's You"
            description="Enter the 6-digit code from your authenticator app to continue."
            onSubmit={handleSubmit}
            footer={
                <>
                    <DialogClose asChild>
                        <Button type="button" variant="secondary">
                            Cancel
                        </Button>
                    </DialogClose>
                    <Button type="submit" disabled={!canSubmit}>
                        Continue
                    </Button>
                </>
            }
        >
            <div className="flex flex-col gap-1">
                <div className="flex items-center gap-2">
                    <Label htmlFor={codeId}>Verification code</Label>
                    {form.errors.code && (
                        <FieldErrorHint
                            message={form.errors.code}
                            isFieldFocused
                        />
                    )}
                </div>
                <TwoFactorCodeInput
                    id={codeId}
                    value={form.data.code}
                    onChange={(code) => {
                        form.setData('code', code);
                        form.clearErrors('code');
                    }}
                    disabled={form.processing}
                    hasError={Boolean(form.errors.code)}
                    autoFocus
                />
            </div>
        </Modal>
    );
}
