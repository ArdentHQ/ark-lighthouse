import { Form, Head, Link } from '@inertiajs/react';
import { AuthCard } from '@/components/auth/auth-card';
import { AuthInput } from '@/components/auth/auth-input';
import { AuthPasswordInput } from '@/components/auth/auth-password-input';
import { Button } from '@/components/ui/button';
import { Spinner } from '@/components/ui/spinner';
import { useNetworkTerms } from '@/hooks/use-network-terms';
import { register } from '@/routes';
import { store } from '@/routes/login';
import { request } from '@/routes/password';

const linkClassName =
    'rounded font-medium text-blue-600 outline-none transition-default hover:text-blue-700 hover:underline focus-visible:ring-3 focus-visible:ring-blue-600/50 dark:text-dark-blue-400 dark:hover:text-dark-blue-500';

type LoginProperties = {
    status?: string;
    canResetPassword: boolean;
};

export default function Login({ status, canResetPassword }: LoginProperties) {
    const terms = useNetworkTerms();

    return (
        <>
            <Head title="Log in" />

            <AuthCard
                title="Welcome back"
                description={`Sign in to manage your ${terms.singular} and alerts.`}
            >
                {status && (
                    <p className="text-sm leading-5 font-medium text-green-700">
                        {status}
                    </p>
                )}

                <Form
                    {...store.form()}
                    resetOnSuccess={['password']}
                    className="group/form flex flex-col gap-4"
                >
                    {({ processing, errors }) => (
                        <>
                            <div className="flex flex-col gap-3">
                                <div className="flex flex-col gap-1">
                                    <label
                                        htmlFor="email"
                                        className="text-sm leading-5 font-medium text-gray-700 dark:text-dark-200"
                                    >
                                        Email
                                    </label>
                                    <AuthInput
                                        id="email"
                                        type="email"
                                        name="email"
                                        required
                                        autoFocus
                                        autoComplete="email"
                                        placeholder="you@example.com"
                                        error={errors.email}
                                    />
                                </div>

                                <div className="flex flex-col gap-1">
                                    <div className="flex items-center justify-between text-sm leading-5">
                                        <label
                                            htmlFor="password"
                                            className="font-medium text-gray-700 dark:text-dark-200"
                                        >
                                            Password
                                        </label>
                                        {canResetPassword && (
                                            <Link
                                                href={request()}
                                                className={linkClassName}
                                            >
                                                Forgot password?
                                            </Link>
                                        )}
                                    </div>
                                    <AuthPasswordInput
                                        id="password"
                                        name="password"
                                        required
                                        autoComplete="current-password"
                                        placeholder="••••••••••••••••••••••"
                                        error={errors.password ?? errors.email}
                                    />
                                </div>
                            </div>

                            <div className="flex flex-col items-center gap-3">
                                <Button
                                    type="submit"
                                    variant="primary"
                                    disabled={processing}
                                    data-test="login-button"
                                    className="w-full group-has-[input:placeholder-shown]/form:bg-gray-200 group-has-[input:placeholder-shown]/form:text-gray-500 dark:group-has-[input:placeholder-shown]/form:border dark:group-has-[input:placeholder-shown]/form:border-dark-600 dark:group-has-[input:placeholder-shown]/form:bg-dark-800 dark:group-has-[input:placeholder-shown]/form:text-dark-500"
                                >
                                    {processing && <Spinner />}
                                    Log in
                                </Button>

                                <p className="flex gap-1.5 text-xs leading-4 font-medium text-gray-700 dark:text-dark-200">
                                    Don't have an account?
                                    <Link
                                        href={register()}
                                        className={linkClassName}
                                    >
                                        Claim a {terms.singular}
                                    </Link>
                                </p>
                            </div>
                        </>
                    )}
                </Form>
            </AuthCard>
        </>
    );
}
