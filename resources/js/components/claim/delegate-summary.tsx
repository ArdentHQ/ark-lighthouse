import { toast } from 'sonner';
import CopyIcon from '@/../images/icons/copy.svg?react';
import ExternalLinkIcon from '@/../images/icons/external-link.svg?react';
import { DelegateClaimBadge } from '@/components/home/delegate-claim-badge';
import { DelegateStatusBadge } from '@/components/home/delegate-status-badge';
import { useClipboard } from '@/hooks/use-clipboard';
import { truncateMiddle } from '@/lib/utils';
import type { Delegate } from '@/types';

type DelegateSummaryProperties = {
    delegate: Delegate;
};

export function DelegateSummary({ delegate }: DelegateSummaryProperties) {
    const [, copy] = useClipboard();

    const handleCopyAddress = async () => {
        if (await copy(delegate.address)) {
            toast.success('Address copied');
        }
    };

    return (
        <section
            aria-label="Delegate"
            className="flex flex-col gap-3 bg-gray-200 px-2 pt-4 pb-2 max-sm:-mx-6 sm:rounded-xl"
        >
            <div className="grid grid-cols-[1fr_auto] items-center gap-2 px-2 sm:flex sm:gap-3 sm:px-4">
                <p className="col-span-2 border-b border-dashed border-gray-300 pb-2 text-base leading-6 font-semibold text-gray-900 sm:order-3 sm:border-0 sm:pb-0">
                    {delegate.username}
                </p>
                <span
                    aria-hidden="true"
                    className="hidden h-5 w-px bg-gray-300 sm:order-2 sm:block"
                />
                <p className="text-base leading-6 font-semibold text-gray-700 sm:order-1">
                    {delegate.rank === null
                        ? 'Unranked'
                        : `Rank #${delegate.rank}`}
                </p>
                <span className="flex items-center gap-2 sm:order-4 sm:ml-auto">
                    <DelegateClaimBadge isClaimed={delegate.is_claimed} />
                    <DelegateStatusBadge status={delegate.status} />
                </span>
            </div>

            <div className="flex h-12 items-center justify-between gap-4 rounded-lg bg-white px-4 py-3">
                <div className="flex min-w-0 items-center gap-2 text-base leading-6 font-semibold">
                    <span className="text-gray-700">Address</span>
                    <span className="truncate text-gray-900">
                        <span className="md:hidden">
                            {truncateMiddle(delegate.address, 5)}
                        </span>
                        <span className="max-md:hidden">
                            {delegate.address}
                        </span>
                    </span>
                    <button
                        type="button"
                        aria-label={`Copy address of ${delegate.username}`}
                        onClick={handleCopyAddress}
                        className="flex shrink-0 cursor-pointer rounded p-1 text-gray-700 outline-none transition-default hover:bg-gray-200 hover:text-gray-900 focus-visible:ring-3 focus-visible:ring-blue-600/50 max-sm:ml-auto"
                    >
                        <span className="flex size-4 items-center justify-center">
                            <CopyIcon
                                aria-hidden="true"
                                className="-scale-x-100"
                            />
                        </span>
                    </button>
                </div>

                <a
                    href={delegate.explorer_url}
                    target="_blank"
                    rel="noopener noreferrer"
                    aria-label={`View ${delegate.username} on ARKScan`}
                    className="flex shrink-0 items-center gap-2 rounded text-sm leading-5 font-semibold text-blue-600 outline-none hover:text-blue-700 focus-visible:ring-3 focus-visible:ring-blue-600/50"
                >
                    <span aria-hidden="true" className="max-sm:hidden">
                        View on ARKScan
                    </span>
                    <ExternalLinkIcon
                        aria-hidden="true"
                        className="size-3 text-gray-500 max-sm:size-4 max-sm:text-gray-700"
                    />
                </a>
            </div>
        </section>
    );
}
