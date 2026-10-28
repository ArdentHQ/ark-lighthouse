import { Link } from '@inertiajs/react';
import {
    DelegateActionButton,
    delegateActionClassName,
} from '@/components/delegates/delegate-action-button';
import type { Delegate } from '@/types';
import { show as showDelegateClaim } from '@/routes/delegates/claim';

type DelegateClaimActionProperties = {
    delegate: Delegate;
    isClaimedByUser?: boolean;
};

export function DelegateClaimAction({
    delegate,
    isClaimedByUser = false,
}: DelegateClaimActionProperties) {
    if (isClaimedByUser) {
        return (
            <DelegateActionButton
                aria-label={`Unclaim ${delegate.username}`}
                disabled
                className="text-red-400"
            >
                Unclaim
            </DelegateActionButton>
        );
    }

    return (
        <Link
            href={showDelegateClaim(delegate.username)}
            aria-label={`Claim ${delegate.username}`}
            className={delegateActionClassName}
        >
            Claim
        </Link>
    );
}
