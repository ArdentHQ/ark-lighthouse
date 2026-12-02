import { Link } from '@inertiajs/react';
import { Check } from 'lucide-react';
import { toast } from 'sonner';
import CopyIcon from '@/../images/icons/copy.svg?react';
import { useCopyFeedback } from '@/hooks/use-copy-feedback';
import type { Delegate } from '@/types';
import { challenge as regenerateChallenge } from '@/routes/delegates/claim';

type ClaimMessageActionProperties = {
    delegate: Delegate;
    message: string;
    isExpired: boolean;
    /** Called once a new message replaced the expired one. */
    onRegenerate?: () => void;
};

const buttonClassName =
    'flex cursor-pointer items-center justify-center gap-2 rounded bg-blue-100 px-3 py-2 text-sm leading-5 font-semibold text-blue-600 outline-none transition-default hover:bg-blue-700 hover:text-white focus-visible:ring-3 focus-visible:ring-blue-600/50 max-sm:w-full dark:bg-dark-800 dark:text-dark-50 dark:ring-1 dark:ring-dark-600 dark:ring-inset dark:hover:bg-dark-blue-600 dark:hover:text-white dark:hover:ring-dark-blue-600 dark:focus-visible:ring-3 dark:focus-visible:ring-blue-600/50';

/**
 * Copies the claim message, or asks for a new one once it expired.
 */
export function ClaimMessageAction({
    delegate,
    message,
    isExpired,
    onRegenerate,
}: ClaimMessageActionProperties) {
    const [isCopied, copy] = useCopyFeedback();

    const handleCopyMessage = async () => {
        if (!(await copy(message))) {
            toast.error(
                "Couldn't copy the message. Select it and copy it manually.",
            );
        }
    };

    if (isExpired) {
        return (
            <Link
                href={regenerateChallenge(delegate.address)}
                as="button"
                preserveScroll
                onSuccess={onRegenerate}
                className={buttonClassName}
            >
                Generate New Message
            </Link>
        );
    }

    return (
        <button
            type="button"
            onClick={handleCopyMessage}
            className={buttonClassName}
        >
            {isCopied ? (
                <Check aria-hidden="true" className="size-4" />
            ) : (
                <span className="flex size-4 items-center justify-center">
                    <CopyIcon aria-hidden="true" className="-scale-x-100" />
                </span>
            )}
            <span aria-live="polite">
                {isCopied ? 'Copied' : 'Copy Message'}
            </span>
        </button>
    );
}
