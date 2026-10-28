export type MilestoneActivation = {
    height: number;
    activatesAt: string;
};

export type ReleaseStats = {
    latestVersion: string | null;
    activeCount: number;
    upgraded: number;
    notUpgraded: number;
    claimed: number;
    nextActivation: MilestoneActivation | null;
};

export type ReleaseType = 'regular' | 'network_upgrade';

export type UpgradeDelegate = {
    username: string;
    rank: number | null;
};

export type ReleasePreview = {
    notes: string;
    changelog: string;
    activation: MilestoneActivation | null;
    isActivationUnavailable: boolean;
    delegates: UpgradeDelegate[];
    email: string;
};
