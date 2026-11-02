import { useState } from 'react';
import { DelegateSummary } from '@/components/claim/delegate-summary';
import { VerifyOwnershipForm } from '@/components/claim/verify-ownership-step';
import { SidePanel } from '@/components/side-panel';
import type { DelegateClaim } from '@/types';

type DelegateClaimPanelProperties = {
    claim: DelegateClaim | null;
    onClose: () => void;
};

/**
 * Lets a logged in user verify ownership of another delegate without leaving
 * the delegate list.
 */
export function DelegateClaimPanel({
    claim,
    onClose,
}: DelegateClaimPanelProperties) {
    // Keeps the last claim rendered while the panel slides out after it was cleared.
    const [renderedClaim, setRenderedClaim] = useState(claim);

    if (claim !== null && claim !== renderedClaim) {
        setRenderedClaim(claim);
    }

    const handleOpenChange = (open: boolean) => {
        if (!open) {
            onClose();
        }
    };

    return (
        <SidePanel
            open={claim !== null}
            onOpenChange={handleOpenChange}
            title="Claim Delegate"
            description="Sign a one-time message in ARK Vault to prove you control the address that registered this delegate."
        >
            {renderedClaim !== null && (
                <div className="flex flex-col gap-3 px-6">
                    <DelegateSummary
                        delegate={renderedClaim.delegate}
                        className="rounded-xl max-md:mx-0"
                    />
                    <VerifyOwnershipForm
                        key={renderedClaim.challenge.message}
                        delegate={renderedClaim.delegate}
                        challenge={renderedClaim.challenge}
                        onFindAnother={onClose}
                    />
                </div>
            )}
        </SidePanel>
    );
}
