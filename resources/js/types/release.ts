export type MilestoneActivation = {
    height: number;
    activatesAt: string;
};

export type DashboardMilestone = {
    height: number;
    version: string;
    title: string | null;
    summary: string;
    activatesAt: string | null;
    isReached: boolean;
};

export type ReleaseUpdateStatus = {
    activation: MilestoneActivation | null;
    delegates: UpgradeDelegate[];
};

export type DashboardEarlierRelease = {
    id: number;
    version: string;
    title: string | null;
    githubUrl: string | null;
    updateStatus: ReleaseUpdateStatus | null;
};

export type EditableRelease = DashboardEarlierRelease & {
    updateStatus: ReleaseUpdateStatus;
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

export type ReleaseStatus = 'published' | 'draft';

export type ReleaseStatusCounts = Record<ReleaseStatus | 'all', number>;

export type ReleaseFilter = 'network_upgrade' | 'regular' | 'all_confirmed';

export type AdminRelease = {
    id: number;
    version: string;
    title: string | null;
    type: ReleaseType;
    status: ReleaseStatus;
    summary: string;
    github_url: string | null;
    notes: string | null;
    notify_delegates: boolean;
    milestone_heights: number[];
    removed_milestone_heights: number[];
    milestones: MilestoneActivation[];
    published_at: string | null;
    activation_height: number | null;
    activates_at: string | null;
    confirmed: number;
    active_count: number;
    required_confirmations: number;
};

export type UpgradeDelegate = {
    username: string | null;
    address: string;
    rank: number | null;
    isUpdated: boolean;
};

export type PendingUpgrade = {
    release: {
        id: number;
        version: string;
        title: string;
        type: ReleaseType;
        githubUrl: string;
        notesHtml: string;
        changelogHtml: string;
    };
    activation: MilestoneActivation | null;
    delegates: UpgradeDelegate[];
};

export type ReleasePreview = {
    notes: string;
    changelog: string;
    activation: MilestoneActivation | null;
    isActivationUnavailable: boolean;
    delegates: UpgradeDelegate[];
    email: string;
};
