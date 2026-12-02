import { Form, router } from '@inertiajs/react';
import { useEffect, useState } from 'react';
import { toast } from 'sonner';
import spinnerIcon from '@/../images/icons/spinner.svg';
import { ClaimStep } from '@/components/claim/claim-step';
import { Input } from '@/components/form/input';
import { Label } from '@/components/form/label';
import { PasswordInput } from '@/components/form/password-input';
import { meetsPasswordRequirements } from '@/components/form/password-requirements';
import { PasswordWithRequirements } from '@/components/form/password-with-requirements';
import { Notification } from '@/components/notification';
import { Button } from '@/components/ui/button';
import { useCountdown } from '@/hooks/use-countdown';
import { useNetworkTerms } from '@/hooks/use-network-terms';
import type { Delegate } from '@/types';
import { privacy, terms as termsRoute } from '@/routes';
import { account } from '@/routes/delegates/claim';

type CreateAccountStepProperties = {
    delegate: Delegate;
    expiresAt: string;
    isRevealed: boolean;
};

type CreateAccountLegalLinkProperties = {
    href: string;
    children: React.ReactNode;
};

type CreateAccountFieldProperties = {
    id: string;
    label: string;
    children: React.ReactNode;
};

const EXPIRED_MESSAGE =
    'Your ownership verification expired. Sign a new message to continue.';

export function CreateAccountStep({
    delegate,
    expiresAt,
    isRevealed,
}: CreateAccountStepProperties) {
    const terms = useNetworkTerms();
    const secondsRemaining = useCountdown(expiresAt);
    const isExpired = secondsRemaining === 0;

    const [email, setEmail] = useState('');
    const [password, setPassword] = useState('');
    const [confirmation, setConfirmation] = useState('');
    const [hasLeftPassword, setHasLeftPassword] = useState(false);
    const [hasServerError, setHasServerError] = useState(false);

    const isPasswordValid = meetsPasswordRequirements(password);
    const isMismatched = confirmation !== '' && confirmation !== password;
    const canSubmit =
        email !== '' && isPasswordValid && confirmation === password;

    // The signature from step 1 is only valid while its message is, so send the user back to sign a new one.
    useEffect(() => {
        if (isExpired) {
            toast.error(EXPIRED_MESSAGE);
            router.reload();
        }
    }, [isExpired]);

    return (
        <ClaimStep
            number={2}
            title="Create your account"
            description={`One account can manage multiple ${terms.plural}.`}
            isRevealed={isRevealed}
        >
            <Form
                {...account.form(delegate.address)}
                options={{ preserveScroll: true }}
                onStart={() => setHasServerError(false)}
                onError={(errors) => {
                    if (errors.challenge) {
                        toast.error(errors.challenge);
                        router.reload();
                    }
                }}
                onHttpException={() => {
                    setHasServerError(true);

                    return false;
                }}
                onNetworkError={() => {
                    setHasServerError(true);

                    return false;
                }}
                className="flex flex-col overflow-hidden rounded-lg border border-gray-300 dark:border-dark-700"
            >
                {({ errors, processing, clearErrors }) => (
                    <>
                        <div className="flex flex-col gap-4 bg-white p-4 dark:bg-dark-900">
                            <div className="flex flex-col gap-3">
                                <CreateAccountField
                                    id="email"
                                    label="Email address"
                                >
                                    <Input
                                        id="email"
                                        name="email"
                                        type="email"
                                        required
                                        autoComplete="email"
                                        placeholder="you@example.com"
                                        value={email}
                                        disabled={processing}
                                        onChange={(event) => {
                                            setEmail(event.target.value);
                                            clearErrors('email');
                                        }}
                                        error={errors.email}
                                    />
                                </CreateAccountField>

                                <CreateAccountField
                                    id="password"
                                    label="Password"
                                >
                                    <PasswordWithRequirements
                                        id="password"
                                        name="password"
                                        required
                                        autoComplete="new-password"
                                        placeholder="Enter password"
                                        value={password}
                                        disabled={processing}
                                        onChange={(event) => {
                                            setPassword(event.target.value);
                                            clearErrors('password');
                                        }}
                                        onBlur={() => setHasLeftPassword(true)}
                                        error={
                                            hasLeftPassword &&
                                            password !== '' &&
                                            !isPasswordValid
                                                ? "Password doesn't meet the requirements."
                                                : errors.password
                                        }
                                    />
                                </CreateAccountField>

                                <CreateAccountField
                                    id="password_confirmation"
                                    label="Confirm password"
                                >
                                    <PasswordInput
                                        id="password_confirmation"
                                        name="password_confirmation"
                                        required
                                        autoComplete="new-password"
                                        placeholder="Re-enter your password"
                                        value={confirmation}
                                        disabled={processing}
                                        onChange={(event) =>
                                            setConfirmation(event.target.value)
                                        }
                                        error={
                                            isMismatched
                                                ? 'Passwords do not match.'
                                                : undefined
                                        }
                                    />
                                </CreateAccountField>
                            </div>

                            {hasServerError ? (
                                <Notification
                                    variant="warning"
                                    title="Unable to create account"
                                >
                                    Something went wrong while creating your
                                    account. Please try again.
                                </Notification>
                            ) : (
                                <Notification
                                    variant="info"
                                    title="You'll receive missed-block alerts, upgrade deadlines, and security advisories."
                                >
                                    Manage these anytime in your account.
                                </Notification>
                            )}
                        </div>

                        <div className="flex border-t border-gray-300 bg-white px-4 py-3 sm:justify-end dark:border-dark-700 dark:bg-dark-900">
                            <Button
                                type="submit"
                                variant="primary"
                                disabled={!canSubmit || processing}
                                className="max-sm:w-full"
                            >
                                {processing && (
                                    <img
                                        src={spinnerIcon}
                                        alt=""
                                        width={20}
                                        height={20}
                                        className="animate-spin"
                                    />
                                )}
                                {processing
                                    ? 'Creating account...'
                                    : hasServerError
                                      ? 'Try again'
                                      : 'Create account'}
                            </Button>
                        </div>

                        <p className="bg-gray-200 px-4 py-2 text-xs leading-4 font-medium text-gray-700 sm:text-right dark:bg-dark-950 dark:text-dark-200">
                            By continuing, you agree to the{' '}
                            <CreateAccountLegalLink href={termsRoute.url()}>
                                Terms
                            </CreateAccountLegalLink>{' '}
                            and{' '}
                            <CreateAccountLegalLink href={privacy.url()}>
                                Privacy Policy
                            </CreateAccountLegalLink>
                            . We store your email and the {terms.singular}'s
                            public address.
                        </p>
                    </>
                )}
            </Form>
        </ClaimStep>
    );
}

function CreateAccountLegalLink({
    href,
    children,
}: CreateAccountLegalLinkProperties) {
    return (
        <a
            href={href}
            target="_blank"
            rel="noopener noreferrer"
            className="cursor-pointer rounded-sm text-blue-600 underline outline-none focus-visible:ring-3 focus-visible:ring-blue-600/50 dark:text-dark-blue-400"
        >
            {children}
        </a>
    );
}

function CreateAccountField({
    id,
    label,
    children,
}: CreateAccountFieldProperties) {
    return (
        <div className="flex flex-col gap-1">
            <Label htmlFor={id}>{label}</Label>
            {children}
        </div>
    );
}
