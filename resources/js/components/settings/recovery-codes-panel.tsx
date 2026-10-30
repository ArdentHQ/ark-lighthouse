import { router } from '@inertiajs/react';
import { useEffect, useRef, useState } from 'react';
import { RecoveryCodesList } from '@/components/settings/recovery-codes-list';
import { SidePanel } from '@/components/side-panel';
import { Button } from '@/components/ui/button';
import { SheetClose } from '@/components/ui/sheet';
import { useTwoFactorAuth } from '@/hooks/use-two-factor-auth';
import { regenerateRecoveryCodes } from '@/routes/two-factor';

type RecoveryCodesPanelProperties = {
    open: boolean;
    onOpenChange: (open: boolean) => void;
};

export function RecoveryCodesPanel({
    open,
    onOpenChange,
}: RecoveryCodesPanelProperties) {
    const { recoveryCodesList, fetchRecoveryCodes, clearTwoFactorAuthData } =
        useTwoFactorAuth();
    const [isRegenerating, setIsRegenerating] = useState(false);
    const fetchRecoveryCodesRef = useRef(fetchRecoveryCodes);

    useEffect(() => {
        fetchRecoveryCodesRef.current = fetchRecoveryCodes;
    }, [fetchRecoveryCodes]);

    useEffect(() => {
        if (open) {
            void fetchRecoveryCodesRef.current();
        }
    }, [open]);

    const handleOpenChange = (isOpen: boolean) => {
        if (!isOpen) {
            clearTwoFactorAuthData();
        }

        onOpenChange(isOpen);
    };

    const handleRegenerate = () => {
        router.visit(regenerateRecoveryCodes(), {
            preserveScroll: true,
            onStart: () => {
                setIsRegenerating(true);
                clearTwoFactorAuthData();
            },
            onSuccess: () => void fetchRecoveryCodes(),
            onFinish: () => setIsRegenerating(false),
        });
    };

    return (
        <SidePanel
            open={open}
            onOpenChange={handleOpenChange}
            title="Recovery Codes"
            description="Use recovery codes to access your account if you lose access to your authenticator app. Generating new codes invalidates the current ones."
            footer={
                <>
                    <Button
                        type="button"
                        variant="secondary"
                        onClick={handleRegenerate}
                        disabled={isRegenerating}
                        className="mr-auto"
                    >
                        Regenerate codes
                    </Button>
                    <SheetClose asChild>
                        <Button type="button">Done</Button>
                    </SheetClose>
                </>
            }
        >
            <div className="px-6">
                <RecoveryCodesList codes={recoveryCodesList} />
            </div>
        </SidePanel>
    );
}
