import { useId, useRef, useState } from 'react';
import type { KeyboardEvent, ReactNode } from 'react';
import XLogoIcon from '@/../images/icons/x-logo.svg?react';
import { ExternalLink } from '@/components/external-link';
import { formatDayMonth, formatTimeAgo } from '@/lib/dates';
import { cn } from '@/lib/utils';
import type { DashboardNews, NewsPost } from '@/types';

type NewsFeedTab = 'x' | 'blog';

type NewsFeedProperties = {
    news: Pick<DashboardNews, 'x' | 'blog'>;
};

type NewsFeedTabButtonProperties = {
    tab: NewsFeedTab;
    label: string;
    isSelected: boolean;
    idPrefix: string;
    buttonRef: (button: HTMLButtonElement | null) => void;
    onSelect: (tab: NewsFeedTab) => void;
    onKeyDown: (event: KeyboardEvent<HTMLButtonElement>) => void;
};

type NewsFeedPanelProperties = {
    tab: NewsFeedTab;
    isSelected: boolean;
    idPrefix: string;
    children: ReactNode;
};

type NewsFeedEmptyProperties = {
    children: ReactNode;
};

type XPostsProperties = {
    handle: string;
    url: string;
    posts: NewsPost[];
};

type XPostCardProperties = {
    post: NewsPost;
    now: number;
};

type BlogPostProperties = {
    url: string;
    post: NewsPost | null;
};

const tabs: NewsFeedTab[] = ['x', 'blog'];

const tabLabels: Record<NewsFeedTab, string> = {
    x: 'X',
    blog: 'Blog',
};

function NewsFeedTabButton({
    tab,
    label,
    isSelected,
    idPrefix,
    buttonRef,
    onSelect,
    onKeyDown,
}: NewsFeedTabButtonProperties) {
    return (
        <button
            ref={buttonRef}
            type="button"
            role="tab"
            id={`${idPrefix}-${tab}-tab`}
            aria-controls={`${idPrefix}-${tab}-panel`}
            aria-selected={isSelected}
            tabIndex={isSelected ? 0 : -1}
            onClick={() => onSelect(tab)}
            onKeyDown={onKeyDown}
            className={cn(
                'flex-1 cursor-pointer rounded px-3 py-1 text-sm leading-5 font-semibold outline-none transition-default focus-visible:ring-3 focus-visible:ring-blue-600/50',
                isSelected
                    ? 'bg-white text-gray-900'
                    : 'text-gray-700 hover:text-gray-900',
            )}
        >
            {label}
        </button>
    );
}

function NewsFeedPanel({
    tab,
    isSelected,
    idPrefix,
    children,
}: NewsFeedPanelProperties) {
    return (
        <div
            role="tabpanel"
            id={`${idPrefix}-${tab}-panel`}
            aria-labelledby={`${idPrefix}-${tab}-tab`}
            hidden={!isSelected}
            className={cn('flex flex-col gap-2', !isSelected && 'hidden')}
        >
            {children}
        </div>
    );
}

function NewsFeedEmpty({ children }: NewsFeedEmptyProperties) {
    return (
        <p className="rounded-lg border border-gray-300 px-4 py-3 text-sm leading-5 text-gray-700">
            {children}
        </p>
    );
}

function XPostCard({ post, now }: XPostCardProperties) {
    return (
        <li className="flex flex-col gap-1.5 rounded-lg border border-gray-300 bg-white px-4 py-3">
            <p className="line-clamp-3 text-sm leading-5 text-gray-700">
                {post.body}
            </p>
            <div className="mt-auto flex items-center justify-between gap-1.5">
                <time
                    dateTime={post.published_at}
                    className="text-xs leading-4 font-semibold text-gray-700"
                >
                    {formatTimeAgo(post.published_at, now)}
                </time>
                <ExternalLink href={post.url}>View on X</ExternalLink>
            </div>
        </li>
    );
}

function XPosts({ handle, url, posts }: XPostsProperties) {
    const [now] = useState(() => Date.now());

    return (
        <>
            <div className="flex items-center justify-between gap-2 rounded-lg border border-gray-200 bg-gray-100 py-2 pr-2 pl-3">
                <p className="flex min-w-0 items-center gap-2 text-sm leading-5 font-semibold text-gray-900">
                    <span className="flex size-4 shrink-0 items-center justify-center">
                        <XLogoIcon aria-hidden="true" className="w-3" />
                    </span>
                    <span className="truncate">@{handle}</span>
                </p>
                <ExternalLink href={url}>Follow</ExternalLink>
            </div>

            {posts.length > 0 ? (
                <ul className="grid gap-2 sm:grid-cols-2 md-lg:grid-cols-1">
                    {posts.map((post) => (
                        <XPostCard
                            key={post.url + post.published_at}
                            post={post}
                            now={now}
                        />
                    ))}
                </ul>
            ) : (
                <NewsFeedEmpty>No posts yet.</NewsFeedEmpty>
            )}
        </>
    );
}

function BlogPost({ url, post }: BlogPostProperties) {
    return (
        <>
            {post === null ? (
                <NewsFeedEmpty>No articles yet.</NewsFeedEmpty>
            ) : (
                <article className="flex flex-col overflow-hidden rounded-lg border border-gray-300">
                    {post.image_url !== null && (
                        <img
                            src={post.image_url}
                            alt=""
                            className="h-35 w-full border-b border-gray-300 object-cover"
                        />
                    )}
                    <div className="flex flex-col gap-1 bg-white px-4 pt-3 pb-4">
                        <h3 className="line-clamp-2 text-base leading-6 font-semibold text-gray-900">
                            {post.title}
                        </h3>
                        <div className="flex flex-col gap-1.5">
                            <p className="line-clamp-2 text-sm leading-5 text-gray-700">
                                {post.body}
                            </p>
                            <div className="flex items-center justify-between gap-1.5">
                                <p className="flex items-center gap-1.5 text-xs leading-4 font-semibold text-gray-700">
                                    <time dateTime={post.published_at}>
                                        {formatDayMonth(post.published_at)}
                                    </time>
                                    {post.reading_minutes !== null && (
                                        <>
                                            <span
                                                aria-hidden="true"
                                                className="h-3 border-l border-gray-300"
                                            />
                                            <span>
                                                {post.reading_minutes} min read
                                            </span>
                                        </>
                                    )}
                                </p>
                                <ExternalLink href={post.url}>
                                    Read article
                                </ExternalLink>
                            </div>
                        </div>
                    </div>
                </article>
            )}
            <div className="flex justify-end px-2">
                <ExternalLink href={url}>All posts</ExternalLink>
            </div>
        </>
    );
}

export function NewsFeed({ news }: NewsFeedProperties) {
    const [selectedTab, setSelectedTab] = useState<NewsFeedTab>('x');
    const tabButtons = useRef<Partial<Record<NewsFeedTab, HTMLButtonElement>>>(
        {},
    );
    const idPrefix = useId();

    function handleTabKeyDown(event: KeyboardEvent<HTMLButtonElement>): void {
        if (event.key !== 'ArrowLeft' && event.key !== 'ArrowRight') {
            return;
        }

        event.preventDefault();

        const step = event.key === 'ArrowRight' ? 1 : -1;
        const nextTab =
            tabs[
                (tabs.indexOf(selectedTab) + step + tabs.length) % tabs.length
            ];

        setSelectedTab(nextTab);
        tabButtons.current[nextTab]?.focus();
    }

    return (
        <section
            aria-label="ARK news"
            className="flex flex-col gap-3 rounded-xl border border-gray-300 bg-white p-2"
        >
            <div
                role="tablist"
                aria-label="News source"
                className="flex gap-1 rounded-lg bg-gray-200 p-1"
            >
                {tabs.map((tab) => (
                    <NewsFeedTabButton
                        key={tab}
                        tab={tab}
                        label={tabLabels[tab]}
                        isSelected={tab === selectedTab}
                        idPrefix={idPrefix}
                        buttonRef={(button) => {
                            if (button !== null) {
                                tabButtons.current[tab] = button;
                            }
                        }}
                        onSelect={setSelectedTab}
                        onKeyDown={handleTabKeyDown}
                    />
                ))}
            </div>

            <NewsFeedPanel
                tab="x"
                isSelected={selectedTab === 'x'}
                idPrefix={idPrefix}
            >
                <XPosts
                    handle={news.x.handle}
                    url={news.x.url}
                    posts={news.x.posts}
                />
            </NewsFeedPanel>

            <NewsFeedPanel
                tab="blog"
                isSelected={selectedTab === 'blog'}
                idPrefix={idPrefix}
            >
                <BlogPost url={news.blog.url} post={news.blog.post} />
            </NewsFeedPanel>
        </section>
    );
}
