export type ActiveSet = {
    activeTotal: number;
    majorityThreshold: number;
    unclaimed: number;
};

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
