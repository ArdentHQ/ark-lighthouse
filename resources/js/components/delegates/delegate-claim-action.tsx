import { Link } from '@inertiajs/react';
import {
    DelegateActionButton,
    delegateActionClassName,
} from '@/components/delegates/delegate-action-button';
import { delegateName } from '@/components/delegates/delegate-name';
import {
    Tooltip,
    TooltipContent,
    TooltipTrigger,
} from '@/components/ui/tooltip';
import { useNetworkTerms } from '@/hooks/use-network-terms';
import { show as showDelegateClaim } from '@/routes/delegates/claim';
import type { Delegate } from '@/types';

type DelegateClaimActionProperties = {
    delegate: Delegate;
    isClaimedByUser?: boolean;
    /** Claims the delegate in place instead of opening its claim page. */
    onClaim?: () => void;
    onUnclaim?: () => void;
};

export function DelegateClaimAction({
    delegate,
    isClaimedByUser = false,
    onClaim,
    onUnclaim,
}: DelegateClaimActionProperties) {
    const terms = useNetworkTerms();

    if (isClaimedByUser) {
        return (
            <DelegateActionButton
                aria-label={`Unclaim ${delegateName(delegate)}`}
                disabled={onUnclaim === undefined}
                onClick={onUnclaim}
                className="text-red-400 not-disabled:hover:bg-red-100 not-disabled:hover:text-red-600"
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
                            aria-label={`Claim ${delegateName(delegate)}`}
                        >
                            Claim
                        </DelegateActionButton>
                    </span>
                </TooltipTrigger>
                <TooltipContent>
                    Resigned {terms.plural} cannot be claimed
                </TooltipContent>
            </Tooltip>
        );
    }

    if (onClaim !== undefined) {
        return (
            <DelegateActionButton
                aria-label={`Claim ${delegateName(delegate)}`}
                onClick={onClaim}
            >
                Claim
            </DelegateActionButton>
        );
    }

    return (
        <Link
            href={showDelegateClaim(delegate.address)}
            aria-label={`Claim ${delegateName(delegate)}`}
            className={delegateActionClassName}
        >
            Claim
        </Link>
    );
}
