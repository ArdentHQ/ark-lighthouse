import type { QueryParams, RouteQueryOptions } from '@/wayfinder';

export type DelegateStatus = 'active' | 'standby' | 'resigned';

export type Delegate = {
    username: string;
    address: string;
    rank: number | null;
    status: DelegateStatus;
    explorer_url: string;
    is_claimed: boolean;
};

export type UnclaimedDelegateNotice = {
    id: string;
    username: string;
};

export type AdminDelegate = Delegate & {
    is_notified: boolean;
    email: string | null;
    last_seen: string | null;
    last_contacted: string | null;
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

export type DelegateFilter = 'standby' | 'not_confirmed' | 'unclaimed';

export type SortDirection = 'asc' | 'desc';

export type DelegatesRoute = {
    url: (options?: RouteQueryOptions) => string;
};

export type DelegatesQuery = QueryParams;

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
