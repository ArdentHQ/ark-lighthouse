import type { Delegate } from '@/types';
import { DelegateName } from '@/components/delegates/delegate-name';
import { DelegateStatusBadge } from '@/components/delegates/delegate-status-badge';
import type { ReactNode } from 'react';
import { cn } from '@/lib/utils';

type DelegateDetailListProperties = {
    delegate: Pick<Delegate, 'username' | 'address' | 'rank' | 'status'>;
    className?: string;
};

type DelegateDetailProperties = {
    label: string;
    children: ReactNode;
};

/**
 * The rank, name and status of a delegate as a list of label and value rows.
 */
export function DelegateDetailList({
    delegate,
    className,
}: DelegateDetailListProperties) {
    return (
        <dl
            className={cn(
                'flex flex-col gap-2 border-gray-300 bg-white p-4',
                className,
            )}
        >
            <DelegateDetail label="Rank">
                {delegate.rank === null ? 'Unranked' : `#${delegate.rank}`}
            </DelegateDetail>
            <DelegateDetail label="Validator">
                <DelegateName delegate={delegate} />
            </DelegateDetail>
            <DelegateDetail label="Status">
                <DelegateStatusBadge status={delegate.status} />
            </DelegateDetail>
        </dl>
    );
}

function DelegateDetail({ label, children }: DelegateDetailProperties) {
    return (
        <div className="flex flex-col gap-0.5 text-sm leading-5 sm:flex-row sm:items-center sm:justify-between">
            <dt className="text-gray-700">{label}</dt>
            <dd className="flex font-semibold text-gray-900">{children}</dd>
        </div>
    );
}
