import type { ComponentPropsWithoutRef, ReactNode } from 'react';
import { cn, truncateMiddle } from '@/lib/utils';

type NamedDelegate = {
    username: string | null;
    address: string;
};

type DelegateNameProperties = Omit<
    ComponentPropsWithoutRef<'span'>,
    'children'
> & {
    delegate: NamedDelegate;
    fallback?: ReactNode;
};

export function delegateName(delegate: NamedDelegate): string {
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
