import { toast } from 'sonner';
import CopyIcon from '@/../images/icons/copy.svg?react';
import ExternalLinkIcon from '@/../images/icons/external-link.svg?react';
import { useClipboard } from '@/hooks/use-clipboard';
import { cn, truncateMiddle } from '@/lib/utils';
import type { Delegate } from '@/types';

type DelegateAddressProperties = {
    delegate: Delegate;
    className?: string;
};

const iconButtonClassName =
    'flex cursor-pointer rounded p-1 text-gray-700 outline-none transition-default hover:bg-gray-300 hover:text-gray-900 focus-visible:ring-3 focus-visible:ring-blue-600/50';

export function DelegateAddress({
    delegate,
    className,
}: DelegateAddressProperties) {
    const [, copy] = useClipboard();

    const handleCopy = async () => {
        if (await copy(delegate.address)) {
            toast.success('Address copied');
        }
    };

    return (
        <span className={cn('flex items-center gap-2', className)}>
            <span title={delegate.address}>
                {truncateMiddle(delegate.address, 5)}
            </span>
            <span className="flex items-center gap-2">
                <button
                    type="button"
                    onClick={handleCopy}
                    aria-label={`Copy address of ${delegate.username}`}
                    className={iconButtonClassName}
                >
                    <span className="flex size-4 items-center justify-center">
                        <CopyIcon aria-hidden="true" className="-scale-x-100" />
                    </span>
                </button>
                <a
                    href={delegate.explorer_url}
                    target="_blank"
                    rel="noopener noreferrer"
                    aria-label={`View ${delegate.username} on the explorer`}
                    className={iconButtonClassName}
                >
                    <span className="flex size-4 items-center justify-center">
                        <ExternalLinkIcon aria-hidden="true" />
                    </span>
                </a>
            </span>
        </span>
    );
}
