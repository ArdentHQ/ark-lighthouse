import ExternalLinkIcon from '@/../images/icons/external-link.svg?react';
import { CopyButton } from '@/components/copy-button';
import { delegateName } from '@/components/delegates/delegate-name';
import { cn, truncateMiddle } from '@/lib/utils';
import type { Delegate } from '@/types';

type DelegateAddressProperties = {
    delegate: Delegate;
    className?: string;
};

/** The icons shrink to 12px on tablet widths, from 768 up to 1024. */
const compactIconClassName = 'md:max-lg:size-3 md:max-lg:[&>svg]:size-full';

/** Keeps each glyph at its drawn size inside the 16px box, so the hover background keeps an even inset. */
const copyIconClassName = '[&>svg]:h-4 [&>svg]:w-3.5';
const externalLinkIconClassName = '[&>svg]:size-3.5';

const iconButtonClassName =
    'flex cursor-pointer rounded p-1 text-gray-700 outline-none transition-default hover:bg-gray-300 hover:text-gray-900 focus-visible:ring-3 focus-visible:ring-blue-600/50 dark:text-dark-200 dark:hover:bg-dark-700 dark:hover:text-dark-50';

export function DelegateAddress({
    delegate,
    className,
}: DelegateAddressProperties) {
    return (
        <span className={cn('flex items-center gap-2', className)}>
            <span title={delegate.address}>
                {truncateMiddle(delegate.address, 5)}
            </span>
            <span className="flex items-center gap-2">
                <CopyButton
                    value={delegate.address}
                    successMessage="Address copied"
                    aria-label={`Copy address of ${delegateName(delegate)}`}
                    className={iconButtonClassName}
                    iconClassName={cn(copyIconClassName, compactIconClassName)}
                />
                <a
                    href={delegate.explorer_url}
                    target="_blank"
                    rel="noopener noreferrer"
                    aria-label={`View ${delegateName(delegate)} on the explorer`}
                    className={iconButtonClassName}
                >
                    <span
                        className={cn(
                            'flex size-4 items-center justify-center',
                            externalLinkIconClassName,
                            compactIconClassName,
                        )}
                    >
                        <ExternalLinkIcon aria-hidden="true" />
                    </span>
                </a>
            </span>
        </span>
    );
}
