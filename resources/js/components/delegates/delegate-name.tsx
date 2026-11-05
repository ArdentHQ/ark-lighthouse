import type { ReactNode } from 'react';
import { truncateMiddle } from '@/lib/utils';
import type { Delegate } from '@/types';

type DelegateNameProperties = Omit<
    React.ComponentPropsWithoutRef<'span'>,
    'children'
> & {
    delegate: Pick<Delegate, 'username' | 'address'>;
    /**
     * Shown instead of the address when the delegate has no username, for
     * places that already show the address next to the name.
     */
    fallback?: ReactNode;
};

/**
 * The delegate's username, or its address when it registered without one.
 */
export function delegateName(
    delegate: Pick<Delegate, 'username' | 'address'>,
): string {
    return delegate.username ?? delegate.address;
}

/**
 * The delegate's username, or its shortened address when it registered
 * without one.
 */
export function DelegateName({
    delegate,
    fallback,
    ...properties
}: DelegateNameProperties) {
    if (delegate.username !== null) {
        return <span {...properties}>{delegate.username}</span>;
    }

    if (fallback !== undefined) {
        return <span {...properties}>{fallback}</span>;
    }

    return (
        <span title={delegate.address} {...properties}>
            {truncateMiddle(delegate.address, 5)}
        </span>
    );
}
