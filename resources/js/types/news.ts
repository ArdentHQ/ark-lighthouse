export type NewsPost = {
    title: string | null;
    body: string;
    url: string;
    image_url: string | null;
    reading_minutes: number | null;
    published_at: string;
};

export type NodeGuide = {
    title: string;
    url: string;
};

export type DashboardNews = {
    blog: {
        url: string;
        post: NewsPost | null;
    };
    guides: NodeGuide[];
};
