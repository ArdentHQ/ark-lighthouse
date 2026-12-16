export type ActiveSetConfirmations = {
    activeTotal: number;
    confirmed: number;
    majorityThreshold: number;
    aboveMajority: number;
    notConfirmed: number;
    unclaimed: number;
};

export type ObservedVersions = {
    version: string | null;
    observed: number;
    confirmedNotObserved: number;
    observedNotConfirmed: number;
    observedOutdated: number;
    versionUnavailable: number;
    observedAt: string | null;
};

export type NetworkStats = {
    activeTotal: number;
    claimedActive: number;
    peers: number;
    peersOnLatestVersion: number;
    latestVersion: string;
};

export type ConfirmationDay = {
    date: string;
    confirmed: number;
    peersUpgraded: number | null;
};

export type ConfirmationHistory = {
    version: string;
    today: string;
    days: ConfirmationDay[];
    estimatedActivation: string | null;
};
