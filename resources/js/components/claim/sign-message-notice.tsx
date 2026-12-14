import { usePage } from '@inertiajs/react';
import InfoOutlineIcon from '@/../images/icons/info-outline.svg?react';
import { SignMessageGuideLink } from '@/components/claim/sign-message-guide-link';
import { cn } from '@/lib/utils';

type SignMessageNoticeProperties = {
    className?: string;
};

export function SignMessageNotice({ className }: SignMessageNoticeProperties) {
    const { name } = usePage().props;

    return (
        <div
            className={cn(
                'flex flex-col gap-2 border-t border-blue-200 bg-blue-100 px-4 py-2 sm:flex-row sm:items-center sm:justify-between dark:border-dark-700 dark:bg-dark-800',
                className,
            )}
        >
            <p className="flex items-center gap-1.5 text-xs leading-4 font-medium text-blue-900 dark:text-dark-blue-200">
                <InfoOutlineIcon
                    aria-hidden="true"
                    className="size-3 shrink-0"
                />
                Off-chain, no fee. {name} never asks for your mnemonic.
            </p>
            <SignMessageGuideLink />
        </div>
    );
}
