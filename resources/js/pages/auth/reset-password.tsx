import { Form, Head, Link } from '@inertiajs/react';
import { useState } from 'react';
import { AuthCard } from '@/components/auth/auth-card';
import { AuthNotification } from '@/components/auth/auth-notification';
import { AuthPasswordInput } from '@/components/auth/auth-password-input';
import {
    PasswordRequirements,
    meetsPasswordRequirements,
} from '@/components/auth/password-requirements';
import { Button } from '@/components/ui/button';
import { Spinner } from '@/components/ui/spinner';
import { login } from '@/routes';
import { request, update } from '@/routes/password';

type ResetPasswordProperties = {
    token: string;
    email: string;
    passwordRules: string;
    status?: string;
    isLinkValid: boolean;
};

export default function ResetPassword({
    token,
    email,
    passwordRules,
    status,
    isLinkValid,
}: ResetPasswordProperties) {
    const [password, setPassword] = useState('');
    const [confirmation, setConfirmation] = useState('');

    const isMismatched = confirmation !== '' && confirmation !== password;
    const canSubmit =
        meetsPasswordRequirements(password) && confirmation === password;

    return (
        <>
            <Head title="Create a new password" />

            <AuthCard
                title="Create a new password"
                description="Choose a new password for your account."
                hasBackToLogin
                isTopAligned={!!status || !isLinkValid}
            >
                {status ? (
                    <>
                        <AuthNotification title="Password updated">
                            Your password has been changed successfully. You can
                            now log in with your new password.
                        </AuthNotification>

                        <Button asChild variant="primary" className="w-full">
                            <Link href={login()}>Back to Log In</Link>
                        </Button>
                    </>
                ) : !isLinkValid ? (
                    <>
                        <AuthNotification
                            title="This link has expired"
                            variant="error"
                        >
                            Password reset links can only be used once and
                            expire after 60 minutes. Request a new one to
                            continue.
                        </AuthNotification>

                        <Button asChild variant="primary" className="w-full">
                            <Link href={request()}>Request a new link</Link>
                        </Button>
                    </>
                ) : (
                    <Form
                        {...update.form()}
                        transform={(data) => ({ ...data, token, email })}
                        resetOnSuccess={['password', 'password_confirmation']}
                        className="flex flex-col gap-4"
                    >
                        {({ processing, errors }) => (
                            <>
                                <div className="flex flex-col gap-3">
                                    <div className="flex flex-col gap-1">
                                        <label
                                            htmlFor="password"
                                            className="text-sm leading-5 font-medium text-gray-700"
                                        >
                                            New password
                                        </label>
                                        <div className="flex flex-col gap-2 rounded bg-gray-200 pb-2 ring-1 ring-transparent ring-inset has-[input:not(:placeholder-shown)]:ring-gray-400">
                                            <AuthPasswordInput
                                                id="password"
                                                name="password"
                                                required
                                                autoFocus
                                                autoComplete="new-password"
                                                placeholder="Enter new password"
                                                passwordrules={passwordRules}
                                                value={password}
                                                onChange={(event) =>
                                                    setPassword(
                                                        event.target.value,
                                                    )
                                                }
                                                error={errors.password}
                                                className="rounded-b-none"
                                            />
                                            <PasswordRequirements
                                                password={password}
                                                className="px-4"
                                            />
                                        </div>
                                    </div>

                                    <div className="flex flex-col gap-1">
                                        <label
                                            htmlFor="password_confirmation"
                                            className="text-sm leading-5 font-medium text-gray-700"
                                        >
                                            Confirm password
                                        </label>
                                        <AuthPasswordInput
                                            id="password_confirmation"
                                            name="password_confirmation"
                                            required
                                            autoComplete="new-password"
                                            placeholder="Re-enter your password"
                                            passwordrules={passwordRules}
                                            value={confirmation}
                                            onChange={(event) =>
                                                setConfirmation(
                                                    event.target.value,
                                                )
                                            }
                                            error={
                                                isMismatched
                                                    ? 'Passwords do not match.'
                                                    : errors.password_confirmation
                                            }
                                        />
                                    </div>
                                </div>

                                <Button
                                    type="submit"
                                    variant="primary"
                                    className="w-full"
                                    disabled={!canSubmit || processing}
                                    data-test="reset-password-button"
                                >
                                    {processing && <Spinner />}
                                    Update password
                                </Button>
                            </>
                        )}
                    </Form>
                )}
            </AuthCard>
        </>
    );
}
