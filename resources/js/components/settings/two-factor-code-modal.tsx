import { useForm } from '@inertiajs/react';
import type { ComponentProps, SubmitEvent } from 'react';
import { useId } from 'react';
import { FieldErrorHint } from '@/components/form/field-error-hint';
import { Label } from '@/components/form/label';
import { Modal } from '@/components/modal';
import { TwoFactorCodeInput } from '@/components/settings/two-factor-code-input';
import { Button } from '@/components/ui/button';
import { DialogClose } from '@/components/ui/dialog';
import { OTP_MAX_LENGTH } from '@/hooks/use-two-factor-auth';
import type { RouteDefinition } from '@/wayfinder';

type TwoFactorCodeModalProperties = {
    open: boolean;
    onOpenChange: (open: boolean) => void;
    title: string;
    description: string;
    submitLabel: string;
    submitVariant?: ComponentProps<typeof Button>['variant'];
    route: RouteDefinition<'post'> | RouteDefinition<'delete'>;
    onSuccess?: () => void;
};

/**
 * Asks for the 6-digit code from the authenticator app and submits it to the
 * given route.
 */
export function TwoFactorCodeModal({
    open,
    onOpenChange,
    title,
    description,
    submitLabel,
    submitVariant,
    route,
    onSuccess,
}: TwoFactorCodeModalProperties) {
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

        form.submit(route, {
            preserveScroll: true,
            preserveState: true,
            onSuccess: () => {
                form.reset();
                onSuccess?.();
            },
            onError: () => form.reset('code'),
        });
    };

    return (
        <Modal
            open={open}
            onOpenChange={handleOpenChange}
            title={title}
            description={description}
            onSubmit={handleSubmit}
            footer={
                <>
                    <DialogClose asChild>
                        <Button type="button" variant="secondary">
                            Cancel
                        </Button>
                    </DialogClose>
                    <Button
                        type="submit"
                        variant={submitVariant}
                        disabled={!canSubmit}
                    >
                        {submitLabel}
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
