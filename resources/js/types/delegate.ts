export type DelegateStatus = 'active' | 'standby' | 'resigned';

export type Delegate = {
    username: string | null;
    address: string;
    rank: number | null;
    status: DelegateStatus;
    explorer_url: string;
    is_claimed: boolean;
};

export type UserDelegate = Delegate & {
    is_claimed_by_user: boolean;
};

export type AdminDelegate = Delegate & {
    is_notified: boolean;
    email: string | null;
    last_seen: string | null;
    last_contacted: string | null;
    emails_sent: number;
    observed_version: string | null;
    is_confirmed: boolean;
    confirmed_version: string | null;
    confirmed_at: string | null;
};

export type AwaitingConfirmation = {
    delegates: AdminDelegate[];
    total: number;
    unclaimed: number;
};

export type DelegateStats = {
    total: number;
    claimed: number;
    pendingConfirmation: number;
    unclaimed: number;
};

export type DelegateStatusCounts = Record<DelegateStatus | 'all', number>;

export type DelegateFilter =
    | 'claimed'
    | 'unclaimed'
    | 'confirmed'
    | 'not_confirmed'
    | 'active'
    | 'standby'
    | 'resigned';

export type SortDirection = 'asc' | 'desc';

export type ClaimChallenge = {
    message: string;
    expiresAt: string;
    isVerified: boolean;
};

export type DelegateClaim = {
    delegate: Delegate;
    challenge: ClaimChallenge;
};

export type ClaimedDelegate = {
    username: string | null;
    address: string;
    rank: number | null;
    status: DelegateStatus;
    explorer_url: string;
    confirmed_version: string | null;
};
