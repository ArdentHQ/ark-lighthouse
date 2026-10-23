import { Form, Head, Link } from '@inertiajs/react';
import { useState } from 'react';
import { AuthCard } from '@/components/auth/auth-card';
import { AuthInput } from '@/components/auth/auth-input';
import { AuthNotification } from '@/components/auth/auth-notification';
import { Button } from '@/components/ui/button';
import { Spinner } from '@/components/ui/spinner';
import { login } from '@/routes';
import { email as sendResetLink } from '@/routes/password';

type ForgotPasswordProperties = {
    status?: string;
};

export default function ForgotPassword({ status }: ForgotPasswordProperties) {
    const [email, setEmail] = useState('');

    return (
        <>
            <Head title="Reset your password" />

            <AuthCard
                title="Reset your password"
                description="Enter the email address associated with your account. We'll send you a link to reset your password."
                hasBackToLogin
                isTopAligned
            >
                {status ? (
                    <>
                        <AuthNotification title="Check your inbox">
                            If an account exists for this email, we've sent a
                            password reset link
                            {email ? ` to ${email}` : ''}.
                        </AuthNotification>

                        <Button asChild variant="primary" className="w-full">
                            <Link href={login()}>Back to Log In</Link>
                        </Button>
                    </>
                ) : (
                    <Form
                        {...sendResetLink.form()}
                        options={{ preserveState: true }}
                        className="flex flex-col gap-4"
                    >
                        {({ processing, errors }) => (
                            <>
                                <div className="flex flex-col gap-1">
                                    <label
                                        htmlFor="email"
                                        className="text-sm leading-5 font-medium text-gray-700"
                                    >
                                        Email address
                                    </label>
                                    <AuthInput
                                        id="email"
                                        type="email"
                                        name="email"
                                        required
                                        autoFocus
                                        autoComplete="email"
                                        placeholder="you@example.com"
                                        value={email}
                                        onChange={(event) =>
                                            setEmail(event.target.value)
                                        }
                                        error={errors.email}
                                    />
                                </div>

                                <Button
                                    type="submit"
                                    variant="primary"
                                    className="w-full"
                                    disabled={processing}
                                    data-test="email-password-reset-link-button"
                                >
                                    {processing && <Spinner />}
                                    Send reset link
                                </Button>
                            </>
                        )}
                    </Form>
                )}
            </AuthCard>
        </>
    );
}
