export type NextActivation = {
    height: number;
    activatesAt: string;
};

export type ReleaseStats = {
    latestVersion: string | null;
    activeCount: number;
    upgraded: number;
    notUpgraded: number;
    claimed: number;
    nextActivation: NextActivation | null;
};
