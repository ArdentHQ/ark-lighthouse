import type { ComponentPropsWithoutRef } from 'react';
import ExternalLinkIcon from '@/../images/icons/external-link.svg?react';
import { cn } from '@/lib/utils';

type ExternalLinkProperties = Omit<
    ComponentPropsWithoutRef<'a'>,
    'target' | 'rel'
>;

export function ExternalLink({
    className,
    children,
    ...properties
}: ExternalLinkProperties) {
    return (
        <a
            target="_blank"
            rel="noreferrer"
            className={cn(
                'inline-flex w-fit cursor-pointer items-center gap-2 rounded text-sm leading-5 font-semibold text-blue-600 outline-none transition-default hover:text-blue-700 focus-visible:ring-3 focus-visible:ring-blue-600/50',
                className,
            )}
            {...properties}
        >
            {children}
            <ExternalLinkIcon
                aria-hidden="true"
                className="size-3 shrink-0 text-gray-500"
            />
            <span className="sr-only">(opens in a new tab)</span>
        </a>
    );
}
