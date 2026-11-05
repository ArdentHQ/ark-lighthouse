import type { ComponentPropsWithoutRef, ReactNode } from 'react';
import { cn, truncateMiddle } from '@/lib/utils';
import type { Delegate } from '@/types';

type DelegateNameProperties = Omit<
    ComponentPropsWithoutRef<'span'>,
    'children'
> & {
    delegate: Pick<Delegate, 'username' | 'address'>;
    fallback?: ReactNode;
};

export function delegateName(
    delegate: Pick<Delegate, 'username' | 'address'>,
): string {
    return delegate.username ?? delegate.address;
}

export function DelegateName({
    delegate,
    fallback,
    className,
    ...properties
}: DelegateNameProperties) {
    if (delegate.username !== null) {
        return (
            <span className={className} {...properties}>
                {delegate.username}
            </span>
        );
    }

    if (fallback !== undefined) {
        return (
            <span className={cn(className, 'text-gray-500')} {...properties}>
                {fallback}
            </span>
        );
    }

    return (
        <span title={delegate.address} className={className} {...properties}>
            {truncateMiddle(delegate.address, 5)}
        </span>
    );
}
