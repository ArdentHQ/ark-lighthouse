import { Form, Head, Link } from '@inertiajs/react';
import InputError from '@/components/input-error';
import { LoginPasswordInput } from '@/components/login/login-password-input';
import { LoginSlider } from '@/components/login/login-slider';
import { Button } from '@/components/ui/button';
import { Spinner } from '@/components/ui/spinner';
import { cn } from '@/lib/utils';
import { register } from '@/routes';
import { store } from '@/routes/login';
import { request } from '@/routes/password';

type LoginProperties = {
    status?: string;
    canResetPassword: boolean;
};

const inputClassName =
    'h-9.5 w-full rounded border border-gray-400 bg-white pl-4 text-sm leading-5 text-gray-900 outline-none transition-default placeholder:text-gray-500 hover:border-blue-400 hover:ring-3 hover:ring-gray-200 focus:border-blue-400 focus:ring-3 focus:ring-gray-200 aria-invalid:border-red-400 sm:h-11 sm:text-base sm:leading-6';

const linkClassName =
    'rounded font-medium text-blue-600 outline-none transition-default hover:text-blue-700 hover:underline focus-visible:ring-3 focus-visible:ring-blue-600/50';

export default function Login({ status, canResetPassword }: LoginProperties) {
    return (
        <>
            <Head title="Log in" />

            <div className="mx-auto flex max-w-300 flex-col rounded-lg border border-gray-300 bg-white pt-3 pb-4 sm:rounded-xl sm:py-4 md:gap-2 md:p-2 lg:mt-8 lg:flex-row">
                <div className="hidden md:block lg:w-128 lg:shrink-0 xl:w-auto xl:flex-1">
                    <LoginSlider />
                </div>

                <div className="flex flex-col gap-3 md:p-6 lg:h-137.5 lg:flex-1 lg:justify-center lg:py-10 xl:w-122 xl:flex-none">
                    <div className="mx-auto flex w-full max-w-110 flex-col gap-1 px-4 sm:px-0">
                        <h1 className="text-xl leading-8 font-semibold text-gray-900 sm:text-2xl sm:leading-9 sm:font-bold">
                            Welcome back
                        </h1>
                        <p className="text-xs leading-4 text-gray-700 sm:text-sm sm:leading-5">
                            Sign in to manage your delegate and alerts.
                        </p>
                    </div>

                    <hr className="border-gray-300 md:hidden" />

                    <div className="mx-auto flex w-full max-w-110 flex-col gap-3 px-4 sm:px-0">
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
                                                className="text-sm leading-5 font-medium text-gray-700"
                                            >
                                                Email
                                            </label>
                                            <input
                                                id="email"
                                                type="email"
                                                name="email"
                                                required
                                                autoFocus
                                                autoComplete="email"
                                                placeholder="you@example.com"
                                                aria-invalid={!!errors.email}
                                                className={cn(
                                                    inputClassName,
                                                    'pr-1.5 sm:pr-2.5',
                                                )}
                                            />
                                            <InputError
                                                message={errors.email}
                                            />
                                        </div>

                                        <div className="flex flex-col gap-1">
                                            <div className="flex items-center justify-between text-sm leading-5">
                                                <label
                                                    htmlFor="password"
                                                    className="font-medium text-gray-700"
                                                >
                                                    Password
                                                </label>
                                                {canResetPassword && (
                                                    <Link
                                                        href={request()}
                                                        className={
                                                            linkClassName
                                                        }
                                                    >
                                                        Forgot password?
                                                    </Link>
                                                )}
                                            </div>
                                            <LoginPasswordInput
                                                id="password"
                                                name="password"
                                                required
                                                autoComplete="current-password"
                                                placeholder="••••••••••••••••••••••"
                                                aria-invalid={!!errors.password}
                                                className={inputClassName}
                                            />
                                            <InputError
                                                message={errors.password}
                                            />
                                        </div>
                                    </div>

                                    <div className="flex flex-col items-center gap-3">
                                        <Button
                                            type="submit"
                                            disabled={processing}
                                            data-test="login-button"
                                            className="h-auto w-full cursor-pointer rounded bg-blue-600 px-3 py-2 leading-5 font-semibold text-white shadow-none transition-default group-has-[input:placeholder-shown]/form:bg-gray-200 group-has-[input:placeholder-shown]/form:text-gray-500 hover:bg-blue-700 disabled:pointer-events-auto disabled:cursor-not-allowed disabled:opacity-100"
                                        >
                                            {processing && <Spinner />}
                                            Log in
                                        </Button>

                                        <p className="flex gap-1.5 text-xs leading-4 font-medium text-gray-700">
                                            Don't have an account?
                                            <Link
                                                href={register()}
                                                className={linkClassName}
                                            >
                                                Claim a delegate
                                            </Link>
                                        </p>
                                    </div>
                                </>
                            )}
                        </Form>
                    </div>
                </div>
            </div>
        </>
    );
}
