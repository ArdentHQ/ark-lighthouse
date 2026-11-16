import { useForm } from '@inertiajs/react';
import type { SubmitEvent } from 'react';
import { useEffect, useId, useRef, useState } from 'react';
import { CopyButton } from '@/components/copy-button';
import { FieldErrorHint } from '@/components/form/field-error-hint';
import { Notification } from '@/components/notification';
import { RecoveryCodesList } from '@/components/settings/recovery-codes-list';
import { TwoFactorCodeInput } from '@/components/settings/two-factor-code-input';
import { SidePanel } from '@/components/side-panel';
import { Button } from '@/components/ui/button';
import { SheetClose } from '@/components/ui/sheet';
import { Spinner } from '@/components/ui/spinner';
import { OTP_MAX_LENGTH, useTwoFactorAuth } from '@/hooks/use-two-factor-auth';
import { cn } from '@/lib/utils';
import { confirm } from '@/routes/two-factor';

const INVALID_CODE_MESSAGE =
    'Invalid or expired code. Try again with a new code.';

const SECTION_CLASS_NAME =
    'flex flex-col gap-1 max-sm:border-t max-sm:border-gray-300 max-sm:px-6 max-sm:py-4 dark:border-dark-700';

const HEADING_CLASS_NAME =
    'text-sm leading-5 font-semibold text-gray-700 sm:text-base sm:leading-6 dark:text-dark-200';

type SetupStep = 'verify' | 'recovery-codes';

type TwoFactorSetupPanelProperties = {
    open: boolean;
    onOpenChange: (open: boolean) => void;
};

export function TwoFactorSetupPanel({
    open,
    onOpenChange,
}: TwoFactorSetupPanelProperties) {
    const codeId = useId();
    const [step, setStep] = useState<SetupStep>('verify');
    const {
        qrCodeSvg,
        manualSetupKey,
        recoveryCodesList,
        fetchSetupData,
        fetchRecoveryCodes,
        clearTwoFactorAuthData,
    } = useTwoFactorAuth();
    const form = useForm({ code: '' });

    const canSubmit =
        form.data.code.length === OTP_MAX_LENGTH && !form.processing;

    const fetchSetupDataRef = useRef(fetchSetupData);

    useEffect(() => {
        fetchSetupDataRef.current = fetchSetupData;
    }, [fetchSetupData]);

    useEffect(() => {
        if (open) {
            void fetchSetupDataRef.current();
        }
    }, [open]);

    const handleOpenChange = (isOpen: boolean) => {
        if (!isOpen) {
            form.reset();
            form.clearErrors();
            clearTwoFactorAuthData();
            setStep('verify');
        }

        onOpenChange(isOpen);
    };

    const handleSubmit = (event: SubmitEvent<HTMLFormElement>) => {
        event.preventDefault();

        if (step === 'recovery-codes') {
            handleOpenChange(false);

            return;
        }

        form.submit(confirm(), {
            errorBag: 'confirmTwoFactorAuthentication',
            preserveScroll: true,
            preserveState: true,
            onSuccess: () => {
                setStep('recovery-codes');
                void fetchRecoveryCodes();
            },
            onError: () => form.reset('code'),
        });
    };

    const isVerifying = step === 'verify';

    return (
        <SidePanel
            open={open}
            onOpenChange={handleOpenChange}
            title={
                isVerifying ? (
                    <>
                        <span className="sm:hidden">Set Up 2FA</span>
                        <span className="max-sm:hidden">
                            Set Up Two-Factor Authentication
                        </span>
                    </>
                ) : (
                    'Save your recovery codes'
                )
            }
            description={
                isVerifying
                    ? 'Add an extra layer of security to your account using an authenticator app.'
                    : undefined
            }
            progress={<SetupProgress step={step} />}
            className="sm:max-w-none md:max-w-150"
            onSubmit={handleSubmit}
            footer={
                isVerifying ? (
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
                            type="submit"
                            disabled={!canSubmit}
                            className="max-sm:flex-1"
                        >
                            Enable 2FA
                        </Button>
                    </>
                ) : (
                    <Button type="submit" className="max-sm:flex-1">
                        Done
                    </Button>
                )
            }
        >
            {isVerifying ? (
                <div className="flex flex-col sm:gap-3 sm:px-6">
                    <section className={SECTION_CLASS_NAME}>
                        <h3 className={HEADING_CLASS_NAME}>
                            1. Scan the QR code
                        </h3>
                        <div className="flex flex-col gap-2 sm:rounded-xl sm:border sm:border-gray-300 sm:bg-white sm:px-2 sm:pt-3 sm:pb-2 dark:border-dark-700 dark:bg-dark-900">
                            <p className="text-xs leading-4 text-gray-700 sm:px-2 sm:text-sm sm:leading-5 dark:text-dark-200">
                                Scan this QR code with your authenticator app.
                            </p>
                            <div className="flex flex-col items-start gap-3 rounded-lg border border-gray-200 bg-linear-to-l from-white from-35% to-gray-200 to-97% p-4 sm:flex-row sm:items-center sm:p-2 dark:border-dark-700 dark:bg-dark-950 dark:bg-none">
                                <div className="flex size-29 shrink-0 items-center justify-center rounded bg-white p-2">
                                    {qrCodeSvg ? (
                                        <div
                                            role="img"
                                            aria-label="QR code for your authenticator app"
                                            className="size-full [&_svg]:size-full"
                                            dangerouslySetInnerHTML={{
                                                __html: qrCodeSvg,
                                            }}
                                        />
                                    ) : (
                                        <Spinner />
                                    )}
                                </div>
                                <div className="flex w-full min-w-0 flex-col gap-3 sm:w-auto">
                                    <div className="flex flex-col gap-0.5">
                                        <p className="text-sm leading-5 font-semibold text-blue-gray-900 dark:text-dark-50">
                                            Can't scan the code?
                                        </p>
                                        <p className="text-sm leading-5 text-gray-700 dark:text-dark-200">
                                            Enter this setup key manually:
                                        </p>
                                    </div>
                                    <div className="flex items-center gap-2 rounded-lg border border-gray-300 bg-white py-1 pr-1 pl-3 sm:rounded dark:border-dark-700 dark:bg-dark-900">
                                        <span className="min-w-0 flex-1 text-sm leading-5 font-medium break-all text-blue-gray-700 dark:text-dark-200">
                                            {manualSetupKey
                                                ? formatSetupKey(manualSetupKey)
                                                : '••••••••'}
                                        </span>
                                        <CopyButton
                                            value={manualSetupKey ?? ''}
                                            successMessage="Setup key copied to clipboard"
                                            disabled={!manualSetupKey}
                                            aria-label="Copy setup key"
                                            className="size-9 shrink-0 items-center justify-center bg-blue-100 text-blue-600 hover:bg-blue-700 hover:text-white disabled:cursor-not-allowed disabled:bg-gray-200 disabled:text-gray-500 dark:border dark:border-dark-600 dark:bg-dark-800 dark:text-dark-50 dark:hover:border-dark-blue-600 dark:hover:bg-dark-blue-600 dark:hover:text-white dark:disabled:border-dark-600 dark:disabled:bg-dark-800 dark:disabled:text-dark-500"
                                        />
                                    </div>
                                </div>
                            </div>
                        </div>
                    </section>
                    <section className={SECTION_CLASS_NAME}>
                        <h3
                            className={cn(
                                HEADING_CLASS_NAME,
                                'flex items-center gap-2',
                            )}
                        >
                            <label htmlFor={codeId}>
                                2. Enter verification code
                            </label>
                            {form.errors.code && (
                                <FieldErrorHint
                                    message={INVALID_CODE_MESSAGE}
                                    isFieldFocused
                                />
                            )}
                        </h3>
                        <div className="flex flex-col gap-3 sm:rounded-xl sm:border sm:border-gray-300 sm:bg-white sm:p-4 dark:border-dark-700 dark:bg-dark-900">
                            <p className="text-xs leading-4 text-gray-700 sm:text-sm sm:leading-5 dark:text-dark-200">
                                Enter the 6-digit code generated by your
                                authenticator app.
                            </p>
                            <TwoFactorCodeInput
                                id={codeId}
                                value={form.data.code}
                                onChange={(code) => {
                                    form.setData('code', code);
                                    form.clearErrors('code');
                                }}
                                disabled={form.processing}
                                hasError={Boolean(form.errors.code)}
                            />
                        </div>
                    </section>
                </div>
            ) : (
                <div className="flex flex-col gap-3 px-6 max-sm:pt-1">
                    <Notification
                        title="Two-factor authentication enabled"
                        className="rounded-lg"
                    >
                        Your account is now protected with an additional layer
                        of security.
                    </Notification>
                    <section className="flex flex-col gap-1">
                        <h3 className={HEADING_CLASS_NAME}>
                            Save your recovery codes
                        </h3>
                        <RecoveryCodesList codes={recoveryCodesList} />
                    </section>
                </div>
            )}
        </SidePanel>
    );
}

function SetupProgress({ step }: { step: SetupStep }) {
    return (
        <div aria-hidden="true" className="flex h-1 shrink-0">
            <span className="w-1/2 bg-yellow-300" />
            <span
                className={cn(
                    'w-1/2',
                    step === 'recovery-codes'
                        ? 'bg-yellow-300'
                        : 'bg-blue-gray-100 dark:bg-dark-700',
                )}
            />
        </div>
    );
}

function formatSetupKey(key: string): string {
    return key.match(/.{1,4}/g)?.join(' ') ?? key;
}
