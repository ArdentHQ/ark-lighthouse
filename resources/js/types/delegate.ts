export type DelegateStatus = 'active' | 'standby' | 'resigned';

export type Delegate = {
    username: string;
    address: string;
    rank: number | null;
    status: DelegateStatus;
    explorer_url: string;
    is_claimed: boolean;
};

export type SortDirection = 'asc' | 'desc';

export type PaginatedResource<T> = {
    data: T[];
    links: {
        first: string;
        last: string;
        prev: string | null;
        next: string | null;
    };
    meta: {
        current_page: number;
        last_page: number;
        per_page: number;
        total: number;
    };
};

export type ClaimChallenge = {
    message: string;
    expiresAt: string;
    isVerified: boolean;
};
