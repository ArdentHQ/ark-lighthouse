import { Check } from 'lucide-react';
import copyIcon from '@/../images/icons/copy.svg';
import externalLinkIcon from '@/../images/icons/external-link.svg';
import { DelegateStatusBadge } from '@/components/claim/delegate-status-badge';
import { useCopyFeedback } from '@/hooks/use-copy-feedback';
import type { ClaimableDelegate } from '@/types';

type DelegateSummaryProperties = {
    delegate: ClaimableDelegate;
};

function truncateMiddle(value: string, visibleCharacters = 5): string {
    if (value.length <= visibleCharacters * 2) {
        return value;
    }

    return `${value.slice(0, visibleCharacters)}...${value.slice(-visibleCharacters)}`;
}

export function DelegateSummary({ delegate }: DelegateSummaryProperties) {
    const [isAddressCopied, copyAddress] = useCopyFeedback();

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
                <span className="sm:order-4 sm:ml-auto">
                    <DelegateStatusBadge status={delegate.status} />
                </span>
            </div>

            <div className="flex h-12 items-center justify-between gap-4 rounded-lg bg-white px-4 py-3">
                <div className="flex min-w-0 items-center gap-2 text-base leading-6 font-semibold">
                    <span className="text-gray-700">Address</span>
                    <span className="truncate text-gray-900">
                        <span className="md:hidden">
                            {truncateMiddle(delegate.address)}
                        </span>
                        <span className="max-md:hidden">
                            {delegate.address}
                        </span>
                    </span>
                    <button
                        type="button"
                        aria-label={
                            isAddressCopied ? 'Address copied' : 'Copy address'
                        }
                        onClick={() => void copyAddress(delegate.address)}
                        className="flex size-6 shrink-0 cursor-pointer items-center justify-center rounded outline-none hover:bg-gray-100 focus-visible:ring-3 focus-visible:ring-blue-600/50 max-sm:ml-auto"
                    >
                        {isAddressCopied ? (
                            <Check
                                aria-hidden="true"
                                className="size-4 text-green-700"
                            />
                        ) : (
                            <img
                                src={copyIcon}
                                alt=""
                                width={13.6549}
                                height={15.5997}
                            />
                        )}
                    </button>
                </div>

                <a
                    href={delegate.explorerUrl}
                    target="_blank"
                    rel="noreferrer"
                    className="flex shrink-0 items-center gap-2 rounded text-sm leading-5 font-semibold text-blue-600 outline-none hover:underline focus-visible:ring-3 focus-visible:ring-blue-600/50"
                >
                    <span className="max-sm:sr-only">View on ARKScan</span>
                    <img
                        src={externalLinkIcon}
                        alt=""
                        width={11.997}
                        height={11.9964}
                        className="max-sm:size-4"
                    />
                </a>
            </div>
        </section>
    );
}
