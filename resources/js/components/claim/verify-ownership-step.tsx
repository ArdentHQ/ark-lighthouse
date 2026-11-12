import { Form, Link } from '@inertiajs/react';
import { useState } from 'react';
import ChevronDownIcon from '@/../images/icons/chevron-down.svg?react';
import InfoOutlineIcon from '@/../images/icons/info-outline.svg?react';
import spinnerIcon from '@/../images/icons/spinner.svg';
import { ClaimExpiryBadge } from '@/components/claim/claim-expiry-badge';
import { ClaimMessageAction } from '@/components/claim/claim-message-action';
import { ClaimStep } from '@/components/claim/claim-step';
import { SignatureInput } from '@/components/claim/signature-input';
import { Label } from '@/components/form/label';
import {
    Collapsible,
    CollapsibleContent,
    CollapsibleTrigger,
} from '@/components/ui/collapsible';
import { useCountdown } from '@/hooks/use-countdown';
import { useNetworkTerms } from '@/hooks/use-network-terms';
import { cn } from '@/lib/utils';
import type { Delegate, ClaimChallenge } from '@/types';
import { home } from '@/routes';
import { verify } from '@/routes/delegates/claim';

type VerifyOwnershipStepProperties = {
    delegate: Delegate;
    challenge: ClaimChallenge;
};

type ClaimMessageProperties = {
    delegate: Delegate;
    message: string;
    secondsRemaining: number;
};

type SignatureFormProperties = {
    delegate: Delegate;
    isExpired: boolean;
};

const SERVER_ERROR_MESSAGE =
    'Signature could not be verified. Check the value and try again.';

export function VerifyOwnershipStep({
    delegate,
    challenge,
}: VerifyOwnershipStepProperties) {
    const terms = useNetworkTerms();
    const secondsRemaining = useCountdown(challenge.expiresAt);

    return (
        <ClaimStep
            number={1}
            title="Verify ownership"
            description={`Sign a one-time message in ARK Vault to prove you control the address that registered this ${terms.singular}.`}
        >
            <div className="flex flex-col gap-3 sm:gap-2">
                <ClaimMessage
                    delegate={delegate}
                    message={challenge.message}
                    secondsRemaining={secondsRemaining}
                />
                <SignatureForm
                    delegate={delegate}
                    isExpired={secondsRemaining === 0}
                />
            </div>
        </ClaimStep>
    );
}

function ClaimMessage({
    delegate,
    message,
    secondsRemaining,
}: ClaimMessageProperties) {
    const isExpired = secondsRemaining === 0;

    return (
        <div className="flex flex-col gap-4 rounded-lg border border-gray-300 bg-white p-4 dark:border-dark-700 dark:bg-dark-900">
            <div className="flex flex-col gap-2 sm:gap-1">
                <div className="flex flex-col gap-1 sm:flex-row sm:items-center sm:justify-between">
                    <h3 className="text-sm leading-5 font-semibold text-gray-700 dark:text-dark-200">
                        1. Message
                    </h3>
                    <ClaimExpiryBadge
                        secondsRemaining={secondsRemaining}
                        className="grid grid-cols-2 sm:flex"
                    />
                </div>
                <p
                    className={cn(
                        'flex items-center rounded border border-gray-300 bg-gray-100 px-4 py-2 text-sm leading-5 break-all sm:text-base sm:leading-6 md:h-11 md:py-0 dark:border-dark-700 dark:bg-dark-800',
                        isExpired
                            ? 'text-gray-500 dark:text-dark-500'
                            : 'text-gray-700 dark:text-dark-200',
                    )}
                >
                    <span className="min-w-0 md:truncate">{message}</span>
                </p>
            </div>

            <div className="flex sm:justify-end">
                <ClaimMessageAction
                    delegate={delegate}
                    message={message}
                    isExpired={isExpired}
                />
            </div>
        </div>
    );
}

function SignatureForm({ delegate, isExpired }: SignatureFormProperties) {
    const terms = useNetworkTerms();
    const [hasServerError, setHasServerError] = useState(false);

    return (
        <Form
            {...verify.form(delegate.address)}
            options={{ preserveScroll: true }}
            onStart={() => setHasServerError(false)}
            onHttpException={() => {
                setHasServerError(true);

                return false;
            }}
            onNetworkError={() => {
                setHasServerError(true);

                return false;
            }}
            className="flex flex-col overflow-hidden rounded border border-gray-300 sm:rounded-lg dark:border-dark-700"
        >
            {({ errors, processing, clearErrors }) => (
                <>
                    <div className="flex flex-col gap-4 bg-white p-4 dark:bg-dark-900">
                        <div className="flex flex-col gap-3">
                            <SigningInstructions />

                            <div className="flex flex-col gap-1">
                                <Label
                                    htmlFor="signature"
                                    className="font-semibold"
                                >
                                    2. Signature
                                </Label>
                                <SignatureInput
                                    errorMessage={
                                        hasServerError
                                            ? SERVER_ERROR_MESSAGE
                                            : errors.signature
                                    }
                                    disabled={processing || isExpired}
                                    onInput={() => {
                                        setHasServerError(false);
                                        clearErrors('signature');
                                    }}
                                />
                            </div>
                        </div>

                        <div className="flex sm:justify-end">
                            <button
                                type="submit"
                                disabled={processing || isExpired}
                                className="flex cursor-pointer items-center justify-center gap-2 rounded bg-blue-600 px-3 py-2 text-sm leading-5 font-semibold text-white outline-none hover:bg-blue-700 focus-visible:ring-3 focus-visible:ring-blue-600/50 disabled:cursor-not-allowed disabled:bg-gray-200 disabled:text-gray-500 max-sm:w-full dark:bg-dark-blue-500 dark:hover:bg-dark-blue-600 dark:disabled:bg-dark-800 dark:disabled:text-dark-500 dark:disabled:ring-1 dark:disabled:ring-dark-600 dark:disabled:ring-inset"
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
                                    ? 'Verifying...'
                                    : hasServerError
                                      ? 'Try again'
                                      : 'Verify Signature'}
                            </button>
                        </div>
                    </div>

                    <p className="flex justify-center gap-2 bg-gray-200 px-4 py-2 text-xs leading-4 font-medium sm:justify-end dark:bg-dark-950">
                        <span className="text-gray-700 dark:text-dark-200">
                            Not your {terms.singular}?
                        </span>
                        <Link
                            href={home()}
                            className="rounded text-blue-600 outline-none hover:text-blue-700 hover:underline focus-visible:ring-3 focus-visible:ring-blue-600/50 dark:text-dark-blue-400 dark:hover:text-dark-blue-400"
                        >
                            Find another
                        </Link>
                    </p>
                </>
            )}
        </Form>
    );
}

function SigningInstructions() {
    const terms = useNetworkTerms();
    const [isOpen, setIsOpen] = useState(false);

    return (
        <Collapsible
            open={isOpen}
            onOpenChange={setIsOpen}
            className="overflow-hidden rounded border border-gray-300 dark:border-dark-700"
        >
            <CollapsibleTrigger className="flex w-full cursor-pointer items-center justify-between gap-2 bg-gray-100 px-4 py-2 text-left text-xs leading-4 font-semibold text-gray-900 outline-none focus-visible:ring-3 focus-visible:ring-blue-600/50 focus-visible:ring-inset sm:hidden dark:bg-dark-900 dark:text-dark-50">
                <span className="flex items-center gap-2">
                    <InfoOutlineIcon
                        aria-hidden="true"
                        className="size-3 shrink-0"
                    />
                    How to sign this message
                </span>
                <span className="flex size-5 items-center justify-center">
                    <ChevronDownIcon
                        aria-hidden="true"
                        className={cn(
                            'size-3 text-gray-700 transition-transform dark:text-dark-200',
                            isOpen && 'rotate-180',
                        )}
                    />
                </span>
            </CollapsibleTrigger>
            <p className="flex items-center gap-2 bg-gray-100 px-4 py-2 text-sm leading-5 font-semibold text-gray-900 max-sm:hidden dark:bg-dark-900 dark:text-dark-50">
                <InfoOutlineIcon
                    aria-hidden="true"
                    className="size-4 shrink-0"
                />
                How to sign this message
            </p>
            <CollapsibleContent
                forceMount
                className="border-t border-gray-300 bg-gray-50 px-4 py-2 data-[state=closed]:hidden sm:data-[state=closed]:block dark:border-dark-700 dark:bg-dark-900"
            >
                <ul className="flex flex-col gap-1 text-xs leading-4 text-gray-700 dark:text-dark-200">
                    <li>
                        <span className="font-semibold text-gray-900 dark:text-dark-50">
                            ARK Vault
                        </span>{' '}
                        - Open the address that registered this {terms.singular}{' '}
                        and sign the message.
                    </li>
                    <li className="flex flex-wrap items-center gap-x-1.5 gap-y-1">
                        <span className="font-semibold text-gray-900 dark:text-dark-50">
                            CLI
                        </span>
                        <span className="text-sm leading-5 text-gray-900 dark:text-dark-50">
                            -
                        </span>
                        <code className="rounded-xs border border-gray-300 bg-gray-200 px-1 font-sans dark:border-dark-700 dark:bg-dark-800">
                            ark message:sign
                        </code>
                        Sign the message using the corresponding address.
                    </li>
                </ul>
            </CollapsibleContent>
        </Collapsible>
    );
}
