import { Link } from '@inertiajs/react';
import {
    DelegateActionButton,
    delegateActionClassName,
} from '@/components/delegates/delegate-action-button';
import {
    Tooltip,
    TooltipContent,
    TooltipTrigger,
} from '@/components/ui/tooltip';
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

    if (delegate.status === 'resigned') {
        return (
            <Tooltip>
                <TooltipTrigger asChild>
                    <span
                        tabIndex={0}
                        className="inline-flex rounded outline-none focus-visible:ring-3 focus-visible:ring-blue-600/50"
                    >
                        <DelegateActionButton
                            disabled
                            aria-label={`Claim ${delegate.username}`}
                        >
                            Claim
                        </DelegateActionButton>
                    </span>
                </TooltipTrigger>
                <TooltipContent>
                    Resigned delegates cannot be claimed
                </TooltipContent>
            </Tooltip>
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
