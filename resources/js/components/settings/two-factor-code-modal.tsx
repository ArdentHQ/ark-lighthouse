import { useForm } from '@inertiajs/react';
import type { ComponentProps, SubmitEvent } from 'react';
import { useId, useState } from 'react';
import { FieldErrorHint } from '@/components/form/field-error-hint';
import { Input } from '@/components/form/input';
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
    /** Shown before the instruction to enter a code. */
    description?: string;
    submitLabel: string;
    submitVariant?: ComponentProps<typeof Button>['variant'];
    route: RouteDefinition<'post'> | RouteDefinition<'delete'>;
    onSuccess?: () => void;
};

const linkClassName =
    'cursor-pointer rounded font-medium text-blue-600 outline-none transition-default hover:text-blue-700 hover:underline focus-visible:ring-3 focus-visible:ring-blue-600/50 dark:text-dark-blue-400 dark:hover:text-dark-blue-500';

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
    const [isRecoveryMode, setIsRecoveryMode] = useState(false);
    const form = useForm({ code: '', recovery_code: '' });

    const instruction = isRecoveryMode
        ? 'Enter one of your recovery codes to continue.'
        : 'Enter the 6-digit code from your authenticator app to continue.';
    const canSubmit =
        (isRecoveryMode
            ? form.data.recovery_code.trim() !== ''
            : form.data.code.length === OTP_MAX_LENGTH) && !form.processing;

    const handleOpenChange = (isOpen: boolean) => {
        if (!isOpen) {
            form.reset();
            form.clearErrors();
            setIsRecoveryMode(false);
        }

        onOpenChange(isOpen);
    };

    const handleSwitchMode = () => {
        form.reset();
        form.clearErrors();
        setIsRecoveryMode(!isRecoveryMode);
    };

    const handleSubmit = (event: SubmitEvent<HTMLFormElement>) => {
        event.preventDefault();

        form.submit(route, {
            preserveScroll: true,
            preserveState: true,
            onSuccess: () => {
                form.reset();
                setIsRecoveryMode(false);
                onSuccess?.();
            },
            onError: () => form.reset('code', 'recovery_code'),
        });
    };

    return (
        <Modal
            open={open}
            onOpenChange={handleOpenChange}
            title={title}
            description={
                description === undefined
                    ? instruction
                    : `${description} ${instruction}`
            }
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
                        variant={submitVariant}
                        disabled={!canSubmit}
                        className="flex-1 md:flex-none"
                    >
                        {submitLabel}
                    </Button>
                </>
            }
        >
            <div className="flex flex-col gap-2">
                <div className="flex flex-col gap-1">
                    <div className="flex items-center gap-2">
                        <Label htmlFor={codeId}>
                            {isRecoveryMode
                                ? 'Recovery code'
                                : 'Verification code'}
                        </Label>
                        {!isRecoveryMode && form.errors.code && (
                            <FieldErrorHint
                                message={form.errors.code}
                                isFieldFocused
                            />
                        )}
                    </div>
                    {isRecoveryMode ? (
                        <Input
                            id={codeId}
                            autoComplete="one-time-code"
                            placeholder="Recovery code"
                            value={form.data.recovery_code}
                            onChange={(event) => {
                                form.setData(
                                    'recovery_code',
                                    event.target.value,
                                );
                                form.clearErrors('recovery_code');
                            }}
                            disabled={form.processing}
                            error={form.errors.recovery_code}
                            autoFocus
                        />
                    ) : (
                        <div className="w-full md:w-82">
                            <TwoFactorCodeInput
                                id={codeId}
                                value={form.data.code}
                                onChange={(code) => {
                                    form.setData('code', code);
                                    form.clearErrors('code');
                                }}
                                disabled={form.processing}
                                hasError={Boolean(form.errors.code)}
                                isFullWidth
                                autoFocus
                            />
                        </div>
                    )}
                </div>
                <p className="flex flex-wrap gap-x-1.5 gap-y-1 text-xs leading-4 font-medium text-gray-700 dark:text-dark-200">
                    {isRecoveryMode
                        ? 'Have access to your authenticator?'
                        : "Can't access your authenticator?"}
                    <button
                        type="button"
                        className={linkClassName}
                        onClick={handleSwitchMode}
                    >
                        {isRecoveryMode
                            ? 'Use an authentication code'
                            : 'Use a recovery code'}
                    </button>
                </p>
            </div>
        </Modal>
    );
}
