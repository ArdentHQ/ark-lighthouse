import { toast } from 'sonner';
import CopyIcon from '@/../images/icons/copy.svg?react';
import ExternalLinkIcon from '@/../images/icons/external-link.svg?react';
import InfoOutlineIcon from '@/../images/icons/info-outline.svg?react';
import { DelegateClaimBadge } from '@/components/delegates/delegate-claim-badge';
import {
    DelegateName,
    delegateName,
} from '@/components/delegates/delegate-name';
import { DelegateStatusBadge } from '@/components/delegates/delegate-status-badge';
import { useClipboard } from '@/hooks/use-clipboard';
import { useNetworkTerms } from '@/hooks/use-network-terms';
import { capitalise, cn, truncateMiddle } from '@/lib/utils';
import type { Delegate } from '@/types';

type DelegateSummaryProperties = {
    delegate: Delegate;
};

export function DelegateSummary({ delegate }: DelegateSummaryProperties) {
    const terms = useNetworkTerms();
    const [, copy] = useClipboard();

    const handleCopyAddress = async () => {
        if (await copy(delegate.address)) {
            toast.success('Address copied');

            return;
        }

        toast.error(
            "Couldn't copy the address. Select it and copy it manually.",
        );
    };

    return (
        <section
            aria-label={capitalise(terms.singular)}
            className="flex flex-col gap-3 bg-gray-200 px-2 pt-3 pb-2 max-md:-mx-6 md:rounded-xl md:pt-4 dark:bg-dark-950"
        >
            <div className="flex flex-col gap-2 px-3 text-sm leading-5 font-semibold sm:flex-row sm:items-center sm:justify-between sm:px-4 md:text-base md:leading-6">
                <div className="flex flex-col gap-2 sm:flex-row sm:items-center sm:gap-3">
                    <p className="text-gray-900 sm:order-3 dark:text-dark-50">
                        <DelegateName delegate={delegate} />
                    </p>
                    <span
                        aria-hidden="true"
                        className="-mb-px border-t border-dashed border-gray-300 sm:order-2 sm:mb-0 sm:h-5 sm:border-t-0 sm:border-l sm:border-solid dark:border-dark-700"
                    />
                    <p className="text-gray-700 max-sm:hidden sm:order-1 dark:text-dark-200">
                        {delegate.rank === null
                            ? 'Unranked'
                            : `Rank #${delegate.rank}`}
                    </p>
                </div>
                <div className="flex items-center justify-between gap-3">
                    <p className="text-gray-700 sm:hidden dark:text-dark-200">
                        {delegate.rank === null
                            ? 'Unranked'
                            : `Rank #${delegate.rank}`}
                    </p>
                    <span className="flex items-center gap-2">
                        <DelegateClaimBadge isClaimed={delegate.is_claimed} />
                        <DelegateStatusBadge status={delegate.status} />
                    </span>
                </div>
            </div>

            <div className="flex flex-col gap-0.5">
                <div
                    className={cn(
                        'flex items-center gap-2 rounded-t bg-white px-4 py-3 md:rounded-t-lg dark:bg-dark-900',
                        delegate.is_claimed
                            ? 'rounded-b-xs'
                            : 'rounded-b md:rounded-b-lg',
                    )}
                >
                    <span className="flex min-w-0 items-center gap-1.5 text-sm leading-5 font-semibold sm:gap-2 md:text-base md:leading-6">
                        <span className="text-gray-700 dark:text-dark-200">
                            Address
                        </span>
                        <span className="truncate text-gray-900 dark:text-dark-50">
                            <span className="md:hidden">
                                {truncateMiddle(delegate.address, 5)}
                            </span>
                            <span className="max-md:hidden">
                                {delegate.address}
                            </span>
                        </span>
                    </span>
                    <button
                        type="button"
                        aria-label={`Copy address of ${delegateName(delegate)}`}
                        onClick={handleCopyAddress}
                        className="flex shrink-0 cursor-pointer rounded p-1 text-gray-700 outline-none transition-default hover:bg-gray-200 hover:text-gray-900 focus-visible:ring-3 focus-visible:ring-blue-600/50 max-sm:ml-auto dark:text-dark-200 dark:hover:bg-dark-700 dark:hover:text-dark-50"
                    >
                        <span className="flex size-4 items-center justify-center">
                            <CopyIcon
                                aria-hidden="true"
                                className="-scale-x-100"
                            />
                        </span>
                    </button>
                    <a
                        href={delegate.explorer_url}
                        target="_blank"
                        rel="noopener noreferrer"
                        aria-label={`View ${delegateName(delegate)} on ARKScan`}
                        className="flex shrink-0 items-center gap-2 rounded text-sm leading-5 font-semibold text-blue-600 outline-none hover:text-blue-700 focus-visible:ring-3 focus-visible:ring-blue-600/50 max-sm:p-1 max-sm:text-gray-700 max-sm:hover:bg-gray-200 max-sm:hover:text-gray-900 sm:ml-auto dark:text-dark-blue-400 dark:hover:font-medium dark:hover:text-dark-blue-500 dark:hover:underline dark:max-sm:text-dark-200 dark:max-sm:hover:bg-dark-700 dark:max-sm:hover:text-dark-50 dark:max-sm:hover:no-underline"
                    >
                        <span aria-hidden="true" className="max-sm:hidden">
                            View on ARKScan
                        </span>
                        <span className="flex size-4 items-center justify-center sm:size-3">
                            <ExternalLinkIcon
                                aria-hidden="true"
                                className="size-4 sm:size-3 sm:text-gray-500 dark:sm:text-dark-500"
                            />
                        </span>
                    </a>
                </div>
                {delegate.is_claimed && (
                    <p className="flex gap-2 rounded-t-xs rounded-b bg-white px-4 py-2 text-xs leading-4 font-medium text-gray-700 md:rounded-b-lg dark:bg-dark-900 dark:text-dark-200">
                        <InfoOutlineIcon
                            aria-hidden="true"
                            className="mt-0.5 size-3 shrink-0"
                        />
                        Another account has already claimed this{' '}
                        {terms.singular}. You can claim it too; both accounts
                        will receive alerts.
                    </p>
                )}
            </div>
        </section>
    );
}
