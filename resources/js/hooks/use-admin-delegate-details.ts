import { useState } from 'react';
import type { AdminDelegate } from '@/types';

export type AdminDelegateDetailsState = {
    selectedDelegate: AdminDelegate | null;
    isOpen: boolean;
    setIsOpen: (open: boolean) => void;
    handleView: (delegate: AdminDelegate) => void;
};

export function useAdminDelegateDetails(
    delegates: AdminDelegate[],
): AdminDelegateDetailsState {
    const [selectedAddress, setSelectedAddress] = useState<string | null>(null);
    const [isOpen, setIsOpen] = useState(false);

    const selectedDelegate =
        delegates.find((delegate) => delegate.address === selectedAddress) ??
        null;

    const handleView = (delegate: AdminDelegate) => {
        setSelectedAddress(delegate.address);
        setIsOpen(true);
    };

    return {
        selectedDelegate,
        isOpen: isOpen && selectedDelegate !== null,
        setIsOpen,
        handleView,
    };
}
