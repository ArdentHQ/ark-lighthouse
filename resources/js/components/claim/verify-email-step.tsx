import { Form, Link } from '@inertiajs/react';
import { useState } from 'react';
import checkInboxIllustration from '@/../images/claim-check-inbox.svg';
import delegateClaimedIllustration from '@/../images/claim-delegate-claimed.svg';
import spinnerIcon from '@/../images/icons/spinner.svg';
import { ChangeEmailDialog } from '@/components/claim/change-email-dialog';
import { ClaimStatusCard } from '@/components/claim/claim-status-card';
import { ClaimStep } from '@/components/claim/claim-step';
import { delegateName } from '@/components/delegates/delegate-name';
import { Notification } from '@/components/notification';
import { showNotificationToast } from '@/components/notification-toast';
import { Button } from '@/components/ui/button';
import { useCountdown } from '@/hooks/use-countdown';
import { useNetworkTerms } from '@/hooks/use-network-terms';
import { capitalise } from '@/lib/utils';
import type { Delegate } from '@/types';
import { dashboard } from '@/routes';
import { verification } from '@/routes/delegates/claim';

type VerifyEmailStepProperties = {
    delegate: Delegate;
    email: string;
    isVerified: boolean;
    isRevealed: boolean;
    /** When another verification email can be sent, null when it already can. */
    resendAvailableAt: string | null;
};

type CheckInboxCardProperties = {
    delegate: Delegate;
    email: string;
    resendAvailableAt: string | null;
};

const linkClassName =
    'cursor-pointer rounded text-sm leading-5 font-medium text-blue-600 outline-none hover:text-blue-700 hover:underline focus-visible:ring-3 focus-visible:ring-blue-600/50';

export function VerifyEmailStep({
    delegate,
    email,
    isVerified,
    isRevealed,
    resendAvailableAt,
}: VerifyEmailStepProperties) {
    const terms = useNetworkTerms();

    return (
        <ClaimStep
            number={3}
            title={isVerified ? 'Email verified' : 'Verify your email'}
            isRevealed={isRevealed}
        >
            {isVerified ? (
                <ClaimStatusCard
                    title={`${capitalise(terms.singular)} claimed successfully`}
                    description={`${delegateName(delegate)} is now linked to your account and ready to receive updates.`}
                    illustration={delegateClaimedIllustration}
                    actions={
                        <div className="flex sm:justify-end">
                            <Button
                                asChild
                                variant="primary"
                                className="max-sm:w-full"
                            >
                                <Link href={dashboard()}>Go to dashboard</Link>
                            </Button>
                        </div>
                    }
                />
            ) : (
                <CheckInboxCard
                    key={resendAvailableAt}
                    delegate={delegate}
                    email={email}
                    resendAvailableAt={resendAvailableAt}
                />
            )}
        </ClaimStep>
    );
}

function CheckInboxCard({
    delegate,
    email,
    resendAvailableAt,
}: CheckInboxCardProperties) {
    const [isChangingEmail, setIsChangingEmail] = useState(false);
    const [hasResendFailed, setHasResendFailed] = useState(false);
    const secondsUntilResend = useCountdown(
        resendAvailableAt ?? new Date(0).toISOString(),
    );

    const handleEmailUpdated = (newEmail: string) => {
        showNotificationToast({
            variant: 'success',
            title: 'Email address updated',
            message: `A verification email has been sent to ${newEmail}`,
        });
    };

    return (
        <>
            <Form
                {...verification.form(delegate.address)}
                options={{ preserveScroll: true }}
                onStart={() => setHasResendFailed(false)}
                onSuccess={() => {
                    showNotificationToast({
                        title: 'Verification email sent',
                        message: `We've sent a new verification email to ${email}`,
                    });
                }}
                onHttpException={() => {
                    setHasResendFailed(true);

                    return false;
                }}
                onNetworkError={() => {
                    setHasResendFailed(true);

                    return false;
                }}
            >
                {({ processing }) => (
                    <ClaimStatusCard
                        title="Check your inbox"
                        description={`We sent a link to ${email}. Open it to finish the claim and start receiving alerts for missed blocks, required node upgrades, and security advisories.`}
                        illustration={checkInboxIllustration}
                        actions={
                            <>
                                {hasResendFailed && (
                                    <Notification
                                        variant="warning"
                                        title="Resend failed"
                                    >
                                        Unable to resend verification email.
                                        Please try again.
                                    </Notification>
                                )}
                                <div className="flex flex-col items-center gap-4 sm:flex-row sm:justify-end">
                                    <button
                                        type="button"
                                        onClick={() => setIsChangingEmail(true)}
                                        className={linkClassName}
                                    >
                                        Change email address
                                    </button>
                                    <Button
                                        type="submit"
                                        variant="primary"
                                        disabled={
                                            processing || secondsUntilResend > 0
                                        }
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
                                            ? 'Sending...'
                                            : secondsUntilResend > 0
                                              ? `Resend email in ${secondsUntilResend}s`
                                              : hasResendFailed
                                                ? 'Try again'
                                                : 'Resend email'}
                                    </Button>
                                </div>
                            </>
                        }
                        footer={
                            <>
                                You can{' '}
                                <Link
                                    href={dashboard()}
                                    className="rounded outline-none focus-visible:ring-3 focus-visible:ring-blue-600/50 max-sm:text-blue-600 max-sm:underline max-sm:hover:text-blue-700"
                                >
                                    go to the dashboard
                                </Link>{' '}
                                now, but alerts won't be sent until your email
                                is verified.
                            </>
                        }
                    />
                )}
            </Form>

            <ChangeEmailDialog
                delegate={delegate}
                currentEmail={email}
                isOpen={isChangingEmail}
                onOpenChange={setIsChangingEmail}
                onUpdated={handleEmailUpdated}
            />
        </>
    );
}
