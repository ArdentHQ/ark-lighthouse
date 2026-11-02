import { Form, Link } from '@inertiajs/react';
import { Check } from 'lucide-react';
import { useEffect, useRef, useState } from 'react';
import { toast } from 'sonner';
import ChevronDownIcon from '@/../images/icons/chevron-down.svg?react';
import CopyIcon from '@/../images/icons/copy.svg?react';
import InfoOutlineIcon from '@/../images/icons/info-outline.svg?react';
import spinnerIcon from '@/../images/icons/spinner.svg';
import { FieldErrorHint } from '@/components/auth/field-error-hint';
import { ClaimStep } from '@/components/claim/claim-step';
import {
    Collapsible,
    CollapsibleContent,
    CollapsibleTrigger,
} from '@/components/ui/collapsible';
import { useCopyFeedback } from '@/hooks/use-copy-feedback';
import { formatCountdown, useCountdown } from '@/hooks/use-countdown';
import { cn } from '@/lib/utils';
import type { Delegate, ClaimChallenge } from '@/types';
import { home } from '@/routes';
import {
    challenge as regenerateChallenge,
    verify,
} from '@/routes/delegates/claim';

type VerifyOwnershipStepProperties = {
    delegate: Delegate;
    challenge: ClaimChallenge;
};

type VerifyOwnershipFormProperties = VerifyOwnershipStepProperties & {
    /** Replaces the link back to the delegate list, e.g. to close a panel. */
    onFindAnother?: () => void;
};

type ClaimMessageProperties = {
    delegate: Delegate;
    message: string;
    secondsRemaining: number;
};

type SignatureFormProperties = {
    delegate: Delegate;
    isExpired: boolean;
    onFindAnother?: () => void;
};

type SignatureInputProperties = {
    errorMessage?: string;
    disabled: boolean;
    onInput: () => void;
};

const SERVER_ERROR_MESSAGE =
    'Signature could not be verified. Check the value and try again.';

const findAnotherClassName =
    'cursor-pointer rounded text-blue-600 outline-none hover:text-blue-700 hover:underline focus-visible:ring-3 focus-visible:ring-blue-600/50';

const secondaryButtonClassName =
    'flex cursor-pointer items-center justify-center gap-2 rounded bg-blue-100 px-3 py-2 text-sm leading-5 font-semibold text-blue-600 outline-none hover:bg-blue-100 focus-visible:ring-3 focus-visible:ring-blue-600/50 max-sm:w-full';

export function VerifyOwnershipStep({
    delegate,
    challenge,
}: VerifyOwnershipStepProperties) {
    return (
        <ClaimStep
            number={1}
            title="Verify ownership"
            description="Sign a one-time message in ARK Vault to prove you control the address that registered this delegate."
        >
            <VerifyOwnershipForm delegate={delegate} challenge={challenge} />
        </ClaimStep>
    );
}

/**
 * The message to sign and the field to paste its signature into.
 */
export function VerifyOwnershipForm({
    delegate,
    challenge,
    onFindAnother,
}: VerifyOwnershipFormProperties) {
    const secondsRemaining = useCountdown(challenge.expiresAt);

    return (
        <div className="flex flex-col gap-3 sm:gap-2">
            <ClaimMessage
                delegate={delegate}
                message={challenge.message}
                secondsRemaining={secondsRemaining}
            />
            <SignatureForm
                delegate={delegate}
                isExpired={secondsRemaining === 0}
                onFindAnother={onFindAnother}
            />
        </div>
    );
}

function ClaimMessage({
    delegate,
    message,
    secondsRemaining,
}: ClaimMessageProperties) {
    const [isCopied, copy] = useCopyFeedback();
    const isExpired = secondsRemaining === 0;

    const handleCopyMessage = async () => {
        if (!(await copy(message))) {
            toast.error(
                "Couldn't copy the message. Select it and copy it manually.",
            );
        }
    };

    return (
        <div className="flex flex-col gap-4 rounded-lg border border-gray-300 bg-white p-4">
            <div className="flex flex-col gap-2 sm:gap-1">
                <div className="flex flex-col gap-1 sm:flex-row sm:items-center sm:justify-between">
                    <h3 className="text-sm leading-5 font-semibold text-gray-700">
                        1. Message
                    </h3>
                    {isExpired ? (
                        <span className="rounded border border-red-400 bg-red-50 px-2 py-0.75 text-center text-xs leading-4 font-semibold text-red-400">
                            Expired
                        </span>
                    ) : (
                        <span className="grid grid-cols-2 text-center text-xs leading-4 font-semibold text-gray-700 sm:flex">
                            <span className="rounded-l border border-gray-300 bg-gray-200 px-2 py-0.75">
                                Expires in
                            </span>
                            <span
                                suppressHydrationWarning
                                className="rounded-r border-y border-r border-gray-300 bg-gray-50 px-2 py-0.75 tabular-nums"
                            >
                                {formatCountdown(secondsRemaining)}
                            </span>
                        </span>
                    )}
                </div>
                <p
                    className={cn(
                        'flex items-center rounded border border-gray-300 bg-gray-100 px-4 py-2 text-sm leading-5 break-all sm:text-base sm:leading-6 md:h-11 md:py-0',
                        isExpired ? 'text-gray-500' : 'text-gray-700',
                    )}
                >
                    <span className="min-w-0 md:truncate">{message}</span>
                </p>
            </div>

            <div className="flex sm:justify-end">
                {isExpired ? (
                    <Link
                        href={regenerateChallenge(delegate.username)}
                        as="button"
                        preserveScroll
                        className={secondaryButtonClassName}
                    >
                        Generate New Message
                    </Link>
                ) : (
                    <button
                        type="button"
                        onClick={handleCopyMessage}
                        className={secondaryButtonClassName}
                    >
                        {isCopied ? (
                            <Check aria-hidden="true" className="size-4" />
                        ) : (
                            <span className="flex size-4 items-center justify-center">
                                <CopyIcon
                                    aria-hidden="true"
                                    className="-scale-x-100"
                                />
                            </span>
                        )}
                        <span aria-live="polite">
                            {isCopied ? 'Copied' : 'Copy Message'}
                        </span>
                    </button>
                )}
            </div>
        </div>
    );
}

function SignatureForm({
    delegate,
    isExpired,
    onFindAnother,
}: SignatureFormProperties) {
    const [hasServerError, setHasServerError] = useState(false);

    return (
        <Form
            {...verify.form(delegate.username)}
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
            className="flex flex-col overflow-hidden rounded border border-gray-300 sm:rounded-lg"
        >
            {({ errors, processing, clearErrors }) => (
                <>
                    <div className="flex flex-col gap-4 bg-white p-4">
                        <div className="flex flex-col gap-3">
                            <SigningInstructions />

                            <div className="flex flex-col gap-1">
                                <label
                                    htmlFor="signature"
                                    className="text-sm leading-5 font-semibold text-gray-700"
                                >
                                    2. Signature
                                </label>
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
                                className="flex cursor-pointer items-center justify-center gap-2 rounded bg-blue-600 px-3 py-2 text-sm leading-5 font-semibold text-white outline-none hover:bg-blue-700 focus-visible:ring-3 focus-visible:ring-blue-600/50 disabled:cursor-not-allowed disabled:bg-gray-200 disabled:text-gray-500 max-sm:w-full"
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

                    <p className="flex justify-center gap-2 bg-gray-200 px-4 py-2 text-xs leading-4 font-medium sm:justify-end">
                        <span className="text-gray-700">
                            Not your delegate?
                        </span>
                        {onFindAnother === undefined ? (
                            <Link
                                href={home()}
                                className={findAnotherClassName}
                            >
                                Find another
                            </Link>
                        ) : (
                            <button
                                type="button"
                                onClick={onFindAnother}
                                className={findAnotherClassName}
                            >
                                Find another
                            </button>
                        )}
                    </p>
                </>
            )}
        </Form>
    );
}

function SigningInstructions() {
    const [isOpen, setIsOpen] = useState(false);

    return (
        <Collapsible
            open={isOpen}
            onOpenChange={setIsOpen}
            className="overflow-hidden rounded border border-gray-300"
        >
            <CollapsibleTrigger className="flex w-full cursor-pointer items-center justify-between gap-2 bg-gray-100 px-4 py-2 text-left text-xs leading-4 font-semibold text-gray-900 outline-none focus-visible:ring-3 focus-visible:ring-blue-600/50 focus-visible:ring-inset sm:hidden">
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
                            'size-3 text-gray-700 transition-transform',
                            isOpen && 'rotate-180',
                        )}
                    />
                </span>
            </CollapsibleTrigger>
            <p className="flex items-center gap-2 bg-gray-100 px-4 py-2 text-sm leading-5 font-semibold text-gray-900 max-sm:hidden">
                <InfoOutlineIcon
                    aria-hidden="true"
                    className="size-4 shrink-0"
                />
                How to sign this message
            </p>
            <CollapsibleContent
                forceMount
                className="border-t border-gray-300 bg-gray-50 px-4 py-2 data-[state=closed]:hidden sm:data-[state=closed]:block"
            >
                <ul className="flex flex-col gap-1 text-xs leading-4 text-gray-700">
                    <li>
                        <span className="font-semibold text-gray-900">
                            ARK Vault
                        </span>{' '}
                        - Open the address that registered this delegate and
                        sign the message.
                    </li>
                    <li className="flex flex-wrap items-center gap-x-1.5 gap-y-1">
                        <span className="font-semibold text-gray-900">CLI</span>
                        <span className="text-sm leading-5 text-gray-900">
                            -
                        </span>
                        <code className="rounded-xs border border-gray-300 bg-gray-200 px-1 font-sans">
                            ark message:sign
                        </code>
                        Sign the message using the corresponding address.
                    </li>
                </ul>
            </CollapsibleContent>
        </Collapsible>
    );
}

function SignatureInput({
    errorMessage,
    disabled,
    onInput,
}: SignatureInputProperties) {
    const textareaRef = useRef<HTMLTextAreaElement>(null);
    const [isFocused, setIsFocused] = useState(false);
    const hasError = errorMessage !== undefined;

    // `field-sizing: content` grows the field natively; this covers browsers that don't support it yet, up to the CSS max height.
    const growWithContent = () => {
        const textarea = textareaRef.current;

        if (!textarea || CSS.supports('field-sizing', 'content')) {
            return;
        }

        textarea.style.height = 'auto';
        textarea.style.height = `${textarea.scrollHeight + textarea.offsetHeight - textarea.clientHeight}px`;
    };

    // Move focus to the field once a failed verification re-enables it, so the error hint shows and is announced.
    useEffect(() => {
        if (errorMessage !== undefined && !disabled) {
            textareaRef.current?.focus();
        }
    }, [errorMessage, disabled]);

    return (
        <div className="relative">
            <textarea
                ref={textareaRef}
                id="signature"
                name="signature"
                rows={1}
                disabled={disabled}
                onInput={() => {
                    growWithContent();
                    onInput();
                }}
                onFocus={() => setIsFocused(true)}
                onBlur={() => setIsFocused(false)}
                aria-invalid={hasError}
                aria-describedby={hasError ? 'signature-error' : undefined}
                placeholder="Paste your signature or the full JSON response"
                spellCheck={false}
                autoComplete="off"
                className="block field-sizing-content max-h-29 min-h-14 w-full resize-none overflow-y-auto rounded border border-gray-400 bg-white py-1.75 pr-10 pl-4 text-sm leading-5 text-gray-900 outline-none transition-default placeholder:text-gray-500 hover:border-blue-400 hover:ring-3 hover:ring-gray-200 focus:border-blue-600 focus:ring-3 focus:ring-blue-200 disabled:cursor-not-allowed disabled:border-gray-300 disabled:bg-gray-100 disabled:ring-0 aria-invalid:border-red-400 aria-invalid:hover:border-red-400 aria-invalid:hover:ring-red-100 aria-invalid:focus:border-red-400 aria-invalid:focus:ring-red-100 sm:max-h-35 sm:min-h-11 sm:py-2.25 sm:text-base sm:leading-6"
            />

            {hasError && (
                <>
                    <span id="signature-error" className="sr-only">
                        {errorMessage}
                    </span>
                    <span className="absolute top-1/2 right-2.5 -translate-y-1/2">
                        <FieldErrorHint
                            message={errorMessage}
                            isFieldFocused={isFocused}
                        />
                    </span>
                </>
            )}
        </div>
    );
}
