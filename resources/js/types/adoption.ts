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

export type ConfirmationDay = {
    date: string;
    confirmed: number;
};

export type ConfirmationHistory = {
    version: string;
    today: string;
    days: ConfirmationDay[];
    estimatedActivation: string | null;
};
