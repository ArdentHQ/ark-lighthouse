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
    versionUnavailable: number;
};

export type NetworkStats = {
    activeTotal: number;
    claimedActive: number;
    peers: number;
    peersOnLatestVersion: number;
    latestVersion: string;
};
