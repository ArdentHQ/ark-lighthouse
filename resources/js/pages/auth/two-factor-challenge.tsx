import { Form } from '@inertiajs/react';
import { useState } from 'react';
import WarningIcon from '@/../images/icons/warning.svg?react';
import { AuthBackAction, AuthCard } from '@/components/auth/auth-card';
import { Input } from '@/components/form/input';
import { Label } from '@/components/form/label';
import { PageHead } from '@/components/page-head';
import { TwoFactorCodeInput } from '@/components/settings/two-factor-code-input';
import { Button } from '@/components/ui/button';
import { Spinner } from '@/components/ui/spinner';
import { OTP_MAX_LENGTH } from '@/hooks/use-two-factor-auth';
import { store } from '@/routes/two-factor/login';

const linkClassName =
    'cursor-pointer rounded font-medium text-blue-600 outline-none transition-default hover:text-blue-700 hover:underline focus-visible:ring-3 focus-visible:ring-blue-600/50 dark:text-dark-blue-400 dark:hover:text-dark-blue-500';

const GENERIC_ERROR = "Couldn't verify your code. Please try again.";

export default function TwoFactorChallenge() {
    const [isRecoveryMode, setIsRecoveryMode] = useState(false);
    const [code, setCode] = useState('');
    const [recoveryCode, setRecoveryCode] = useState('');
    const [hasRequestFailed, setHasRequestFailed] = useState(false);

    const canSubmit = isRecoveryMode
        ? recoveryCode.trim() !== ''
        : code.length === OTP_MAX_LENGTH;

    const handleRequestFailure = (): false => {
        setHasRequestFailed(true);

        return false;
    };

    const switchMode = (clearErrors: () => void): void => {
        setIsRecoveryMode(!isRecoveryMode);
        setCode('');
        setRecoveryCode('');
        setHasRequestFailed(false);
        clearErrors();
    };

    return (
        <>
            <PageHead
                title="Two-factor authentication"
                description="Confirm your login with your authentication code or a recovery code."
                noIndex
            />

            <Form
                {...store.form()}
                transform={() =>
                    isRecoveryMode ? { recovery_code: recoveryCode } : { code }
                }
                onHttpException={handleRequestFailure}
                onNetworkError={handleRequestFailure}
                onStart={() => setHasRequestFailed(false)}
                onError={() => setCode('')}
            >
                {({ errors, processing, clearErrors }) => {
                    const codeError = errors.code
                        ? 'The authentication code is invalid. Please try again.'
                        : hasRequestFailed
                          ? GENERIC_ERROR
                          : undefined;
                    const recoveryCodeError = errors.recovery_code
                        ? 'The recovery code is invalid or has already been used.'
                        : hasRequestFailed
                          ? GENERIC_ERROR
                          : undefined;

                    return (
                        <AuthCard
                            title={
                                isRecoveryMode
                                    ? 'Recovery code'
                                    : 'Two-factor authentication'
                            }
                            description={
                                isRecoveryMode
                                    ? 'Enter one of your recovery codes to access your account.'
                                    : 'Enter the 6-digit code from your authenticator app to continue.'
                            }
                            hasBackToLogin
                            backAction={
                                isRecoveryMode ? (
                                    <AuthBackAction
                                        onClick={() => switchMode(clearErrors)}
                                    >
                                        Back to Two-factor authentication
                                    </AuthBackAction>
                                ) : undefined
                            }
                        >
                            <div className="flex flex-col gap-4">
                                {isRecoveryMode ? (
                                    <div className="flex flex-col gap-1">
                                        <Label htmlFor="recovery_code">
                                            Enter recovery code
                                        </Label>
                                        <Input
                                            id="recovery_code"
                                            name="recovery_code"
                                            required
                                            autoFocus
                                            autoComplete="one-time-code"
                                            placeholder="Recovery code"
                                            value={recoveryCode}
                                            onChange={(event) => {
                                                setRecoveryCode(
                                                    event.target.value,
                                                );
                                                setHasRequestFailed(false);
                                            }}
                                            error={recoveryCodeError}
                                        />
                                    </div>
                                ) : (
                                    <div className="flex flex-col gap-2">
                                        <TwoFactorCodeInput
                                            value={code}
                                            onChange={(value) => {
                                                setCode(value);
                                                setHasRequestFailed(false);
                                                clearErrors('code');
                                            }}
                                            disabled={processing}
                                            hasError={codeError !== undefined}
                                            isFullWidth
                                            autoFocus
                                        />
                                        {codeError && (
                                            <CodeError message={codeError} />
                                        )}
                                    </div>
                                )}

                                <div className="flex flex-col items-center gap-3">
                                    <Button
                                        type="submit"
                                        variant="primary"
                                        className="w-full"
                                        disabled={!canSubmit || processing}
                                    >
                                        {processing && <Spinner />}
                                        Continue
                                    </Button>

                                    <p className="flex flex-col items-center gap-1 text-center text-xs leading-4 font-medium text-gray-700 sm:flex-row sm:gap-1.5 dark:text-dark-200">
                                        {isRecoveryMode
                                            ? 'Have access to your authenticator?'
                                            : "Can't access your authenticator?"}
                                        <button
                                            type="button"
                                            className={linkClassName}
                                            onClick={() =>
                                                switchMode(clearErrors)
                                            }
                                        >
                                            {isRecoveryMode
                                                ? 'Use an authentication code'
                                                : 'Use a recovery code'}
                                        </button>
                                    </p>
                                </div>
                            </div>
                        </AuthCard>
                    );
                }}
            </Form>
        </>
    );
}

function CodeError({ message }: { message: string }) {
    return (
        <p
            role="alert"
            className="flex items-center gap-2 rounded border border-yellow-200 bg-yellow-50 px-3 py-2 text-sm leading-5 font-medium text-yellow-900 dark:border-yellow-300 dark:bg-dark-900 dark:text-yellow-800"
        >
            <span className="flex size-4 shrink-0 items-center justify-center">
                <WarningIcon aria-hidden="true" />
            </span>
            {message}
        </p>
    );
}
