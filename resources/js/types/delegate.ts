export type DelegateStatus = 'active' | 'standby' | 'resigned';

export type ClaimableDelegate = {
    username: string;
    address: string;
    rank: number | null;
    status: DelegateStatus;
    explorerUrl: string;
};

export type ClaimChallenge = {
    message: string;
    expiresAt: string;
    isVerified: boolean;
};
