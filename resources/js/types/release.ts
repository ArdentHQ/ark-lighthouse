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
