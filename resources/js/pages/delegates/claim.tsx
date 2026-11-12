import { Head, Link, setLayoutProps, usePage } from '@inertiajs/react';
import { useState } from 'react';
import ChevronDownIcon from '@/../images/icons/chevron-down.svg?react';
import { ClaimStepBar } from '@/components/claim/claim-step-bar';
import { CreateAccountStep } from '@/components/claim/create-account-step';
import { DelegateSummary } from '@/components/claim/delegate-summary';
import { VerifyEmailStep } from '@/components/claim/verify-email-step';
import { VerifyOwnershipStep } from '@/components/claim/verify-ownership-step';
import { delegateName } from '@/components/delegates/delegate-name';
import { HighlightedText } from '@/components/highlighted-text';
import { useNetworkTerms } from '@/hooks/use-network-terms';
import { capitalise } from '@/lib/utils';
import type { Delegate, ClaimChallenge } from '@/types';
import { home } from '@/routes';

type DelegateClaimProperties = {
    delegate: Delegate;
    challenge: ClaimChallenge;
    isClaimedByUser: boolean;
    resendAvailableAt: string | null;
};

export default function DelegateClaim({
    delegate,
    challenge,
    isClaimedByUser,
    resendAvailableAt,
}: DelegateClaimProperties) {
    const terms = useNetworkTerms();
    const { auth } = usePage().props;
    const [wasVerifiedOnLoad] = useState(challenge.isVerified);
    const [wasClaimedOnLoad] = useState(isClaimedByUser);

    setLayoutProps({ topSpacing: 'compact', flushBottomOnMobile: true });

    return (
        <>
            <Head title={`Claim ${delegateName(delegate)}`} />

            <div className="mx-auto flex w-full max-w-300 flex-col md:gap-2">
                <div className="flex flex-col gap-2 md:gap-8">
                    <Link
                        href={home()}
                        className="inline-flex w-fit items-center gap-1.5 rounded px-1.5 py-0.5 text-xs leading-4 font-medium text-gray-700 outline-none hover:text-gray-900 focus-visible:ring-3 focus-visible:ring-blue-600/50 dark:text-dark-200 dark:hover:text-dark-50"
                    >
                        <ChevronDownIcon
                            aria-hidden="true"
                            className="size-2.5 rotate-90"
                        />
                        Back to {capitalise(terms.plural)}
                    </Link>

                    <div className="flex flex-col gap-4">
                        <div className="flex flex-col gap-1">
                            <h1 className="flex flex-wrap items-center gap-x-2 text-2xl leading-9 font-semibold text-gray-900 md:text-4xl md:leading-13 dark:text-dark-50">
                                <HighlightedText className="px-2 dark:px-0 dark:text-dark-50 dark:[&>[aria-hidden]]:hidden">
                                    Claim
                                </HighlightedText>
                                {capitalise(terms.singular)}
                            </h1>
                            <p className="text-sm leading-5 font-medium text-gray-700 dark:text-dark-200">
                                Verify that you operate this {terms.singular} to
                                get alerts for missed blocks, required node
                                upgrades, and security advisories.
                            </p>
                        </div>

                        <DelegateSummary delegate={delegate} />
                    </div>
                </div>

                <span
                    aria-hidden="true"
                    className="mx-auto h-4 w-px bg-gray-300 max-md:hidden dark:bg-dark-700"
                />

                {isClaimedByUser && auth.user ? (
                    <>
                        <ClaimStepBar
                            number={1}
                            title="Ownership verified"
                            isCompleted
                        />
                        <ClaimStepBar
                            number={2}
                            title="Account created"
                            isCompleted
                        />
                        <VerifyEmailStep
                            delegate={delegate}
                            email={auth.user.email}
                            isVerified={auth.user.email_verified_at !== null}
                            isRevealed={!wasClaimedOnLoad}
                            resendAvailableAt={resendAvailableAt}
                        />
                    </>
                ) : challenge.isVerified ? (
                    <>
                        <ClaimStepBar
                            number={1}
                            title="Ownership verified"
                            isCompleted
                        />
                        {auth.user ? (
                            <ClaimStepBar
                                number={2}
                                title="Create your account"
                            />
                        ) : (
                            <CreateAccountStep
                                delegate={delegate}
                                expiresAt={challenge.expiresAt}
                                isRevealed={!wasVerifiedOnLoad}
                            />
                        )}
                    </>
                ) : (
                    <>
                        <VerifyOwnershipStep
                            key={challenge.message}
                            delegate={delegate}
                            challenge={challenge}
                        />
                        <ClaimStepBar number={2} title="Create your account" />
                    </>
                )}
                {!isClaimedByUser && (
                    <ClaimStepBar number={3} title="Verify your email" />
                )}
            </div>
        </>
    );
}
