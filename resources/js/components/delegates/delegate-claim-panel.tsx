import { useForm } from '@inertiajs/react';
import type { SubmitEvent } from 'react';
import { useState } from 'react';
import spinnerIcon from '@/../images/icons/spinner.svg';
import { ClaimExpiryBadge } from '@/components/claim/claim-expiry-badge';
import { ClaimMessageAction } from '@/components/claim/claim-message-action';
import { SignMessageGuideLink } from '@/components/claim/sign-message-guide-link';
import { SignatureInput } from '@/components/claim/signature-input';
import { DelegateClaimBadge } from '@/components/delegates/delegate-claim-badge';
import { DelegateDetailList } from '@/components/delegates/delegate-detail-list';
import { Label } from '@/components/form/label';
import { SidePanel } from '@/components/side-panel';
import { Button } from '@/components/ui/button';
import { SheetClose } from '@/components/ui/sheet';
import { useCountdown } from '@/hooks/use-countdown';
import { useNetworkTerms } from '@/hooks/use-network-terms';
import { capitalise, cn } from '@/lib/utils';
import type { Delegate, DelegateClaim } from '@/types';
import { verify } from '@/routes/delegates/claim';

type DelegateClaimPanelProperties = {
    claim: DelegateClaim | null;
    onClose: () => void;
};

type ClaimPanelProperties = {
    claim: DelegateClaim;
    isOpen: boolean;
    onClose: () => void;
};

type DelegateDetailsProperties = {
    delegate: Delegate;
};

const SERVER_ERROR_MESSAGE =
    'Signature could not be verified. Check the value and try again.';

/**
 * Lets a logged in user verify ownership of another delegate without leaving
 * the delegate list.
 */
export function DelegateClaimPanel({
    claim,
    onClose,
}: DelegateClaimPanelProperties) {
    // Keeps the last claim rendered while the panel slides out after it was cleared.
    const [renderedClaim, setRenderedClaim] = useState(claim);

    if (claim !== null && claim !== renderedClaim) {
        setRenderedClaim(claim);
    }

    if (renderedClaim === null) {
        return null;
    }

    return (
        <ClaimPanel
            key={renderedClaim.delegate.address}
            claim={renderedClaim}
            isOpen={claim !== null}
            onClose={onClose}
        />
    );
}

function ClaimPanel({ claim, isOpen, onClose }: ClaimPanelProperties) {
    const terms = useNetworkTerms();
    const { delegate, challenge } = claim;
    const secondsRemaining = useCountdown(challenge.expiresAt);
    const isExpired = secondsRemaining === 0;
    const form = useForm({ signature: '' });
    const [hasServerError, setHasServerError] = useState(false);
    const signingSteps = [
        `Open the address that registered this ${terms.singular}.`,
        'Click the three-dot menu (⋮) and select Sign Message.',
        'Sign the message shown above and paste the signature back.',
    ];

    const handleOpenChange = (open: boolean) => {
        if (!open) {
            onClose();
        }
    };

    const handleServerError = () => {
        setHasServerError(true);

        return false;
    };

    const handleSubmit = (event: SubmitEvent<HTMLFormElement>) => {
        event.preventDefault();
        setHasServerError(false);

        form.submit(verify(delegate.address), {
            preserveScroll: true,
            preserveState: true,
            onHttpException: handleServerError,
            onNetworkError: handleServerError,
        });
    };

    const handleRegenerate = () => {
        form.reset();
        form.clearErrors();
    };

    return (
        <SidePanel
            open={isOpen}
            onOpenChange={handleOpenChange}
            title={`Claim ${terms.singular}`}
            onSubmit={handleSubmit}
            bodyClassName="pt-4"
            footer={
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
                        variant="primary"
                        disabled={form.processing || isExpired}
                        className="max-sm:flex-1"
                    >
                        {form.processing ? (
                            <>
                                <img
                                    src={spinnerIcon}
                                    alt=""
                                    width={20}
                                    height={20}
                                    className="animate-spin"
                                />
                                Verifying...
                            </>
                        ) : (
                            <>
                                <span className="sm:hidden">Verify</span>
                                <span className="max-sm:hidden">
                                    Verify Signature
                                </span>
                            </>
                        )}
                    </Button>
                </>
            }
        >
            <div className="flex flex-col gap-3 px-6">
                <DelegateDetails delegate={delegate} />

                <div className="flex flex-col overflow-hidden rounded-lg border border-gray-300 sm:rounded-xl dark:border-dark-700">
                    <div className="flex flex-col gap-3 bg-white p-4 dark:bg-dark-950">
                        <div className="flex flex-col gap-1">
                            <div className="flex items-center justify-between gap-2">
                                <h3 className="text-sm leading-5 font-semibold text-gray-700 dark:text-dark-200">
                                    1. Message
                                </h3>
                                <ClaimExpiryBadge
                                    secondsRemaining={secondsRemaining}
                                />
                            </div>
                            <p
                                className={cn(
                                    'rounded border border-gray-300 bg-gray-100 px-4 py-2 text-sm leading-5 break-all sm:text-base sm:leading-6 dark:border-dark-700 dark:bg-dark-800',
                                    isExpired
                                        ? 'text-gray-500 dark:text-dark-500'
                                        : 'text-gray-700 dark:text-dark-200',
                                )}
                            >
                                {challenge.message}
                            </p>
                        </div>
                        <div className="flex sm:justify-end">
                            <ClaimMessageAction
                                delegate={delegate}
                                message={challenge.message}
                                isExpired={isExpired}
                                onRegenerate={handleRegenerate}
                            />
                        </div>
                    </div>

                    <div className="flex flex-col gap-1 border-t border-gray-300 bg-white p-4 dark:border-dark-700 dark:bg-dark-950">
                        <Label htmlFor="signature" className="font-semibold">
                            2. Signature
                        </Label>
                        <SignatureInput
                            value={form.data.signature}
                            onChange={(event) =>
                                form.setData('signature', event.target.value)
                            }
                            onInput={() => {
                                setHasServerError(false);
                                form.clearErrors('signature');
                            }}
                            errorMessage={
                                hasServerError
                                    ? SERVER_ERROR_MESSAGE
                                    : form.errors.signature
                            }
                            disabled={form.processing || isExpired}
                        />
                    </div>

                    <div className="flex flex-col gap-1 bg-gray-100 px-4 py-3 dark:bg-dark-800">
                        <h3 className="text-sm leading-5 font-semibold text-gray-900 dark:text-dark-50">
                            How to sign this message
                        </h3>
                        <ol className="flex flex-col gap-1 text-xs leading-4 text-gray-700 dark:text-dark-200">
                            {signingSteps.map((step, index) => (
                                <li key={step} className="flex gap-1.5">
                                    <span className="w-3 shrink-0">
                                        {index + 1}.
                                    </span>
                                    {step}
                                </li>
                            ))}
                        </ol>
                        <SignMessageGuideLink />
                    </div>
                </div>
            </div>
        </SidePanel>
    );
}

function DelegateDetails({ delegate }: DelegateDetailsProperties) {
    const terms = useNetworkTerms();
    const isClaimedByOthers = delegate.is_claimed;

    return (
        <section
            aria-label={capitalise(terms.singular)}
            className="flex flex-col"
        >
            <DelegateDetailList
                delegate={delegate}
                className="rounded-t-lg border-x border-t sm:rounded-t-xl"
            />
            <div
                className={cn(
                    'flex flex-col gap-1 rounded-b-lg border-x border-b px-4 pt-2 pb-3 text-sm leading-5 font-medium text-gray-700 sm:flex-row sm:justify-between sm:gap-4 sm:rounded-b-xl dark:text-dark-200',
                    isClaimedByOthers
                        ? 'border-green-200 bg-green-100 sm:items-end dark:border-green-500 dark:bg-green-900'
                        : 'border-gray-300 bg-gray-100 sm:items-start dark:border-dark-700 dark:bg-dark-800',
                )}
            >
                <p className="sm:max-w-90">
                    {isClaimedByOthers
                        ? `This ${terms.singular} is already linked to another account. You can still link it to yours by verifying ownership.`
                        : `Verify ownership to claim this ${terms.singular}`}
                </p>
                <span className="flex shrink-0">
                    <DelegateClaimBadge isClaimed={isClaimedByOthers} />
                </span>
            </div>
        </section>
    );
}
