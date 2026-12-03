import ArkBlogMarkIcon from '@/../images/icons/ark-blog-mark.svg?react';
import { ExternalLink } from '@/components/external-link';
import { formatDayMonth } from '@/lib/dates';
import type { DashboardNews } from '@/types';

type LatestFromBlogProperties = {
    blog: DashboardNews['blog'];
};

export function LatestFromBlog({ blog }: LatestFromBlogProperties) {
    return (
        <section
            aria-labelledby="latest-from-blog-heading"
            className="flex flex-col gap-3 rounded-xl border border-gray-300 bg-white px-2 pt-3 pb-2 dark:border-dark-700 dark:bg-dark-900"
        >
            <div className="flex flex-col gap-0.5 px-4">
                <h2
                    id="latest-from-blog-heading"
                    className="text-lg leading-7.5 font-semibold text-gray-900 dark:text-dark-50"
                >
                    Latest from the blog
                </h2>
                <p className="text-xs leading-4 font-medium text-gray-700 dark:text-dark-200">
                    News and updates from ARK.
                </p>
            </div>

            <div className="flex flex-col gap-2">
                {blog.post === null ? (
                    <p className="rounded-lg border border-gray-300 px-4 py-3 text-sm leading-5 text-gray-700 dark:border-dark-700 dark:text-dark-200">
                        No articles yet.
                    </p>
                ) : (
                    <article className="flex flex-col overflow-hidden rounded-lg border border-gray-300 dark:border-dark-700">
                        {blog.post.image_url !== null && (
                            <div className="relative h-35 w-full">
                                <img
                                    src={blog.post.image_url}
                                    alt=""
                                    className="size-full object-cover"
                                />
                                <div
                                    aria-hidden="true"
                                    className="absolute inset-0 mask-t-from-10% mask-t-to-54% backdrop-blur-[2px]"
                                />
                                <div
                                    aria-hidden="true"
                                    className="absolute inset-0 bg-linear-to-b from-white/0 from-54% to-white dark:from-dark-900/0 dark:to-dark-900"
                                />
                            </div>
                        )}
                        <div className="flex flex-col gap-1 bg-white px-4 pt-3 pb-4 dark:bg-dark-900">
                            <h3 className="line-clamp-2 text-base leading-6 font-semibold text-gray-900 dark:text-dark-50">
                                {blog.post.title}
                            </h3>
                            <div className="flex flex-col gap-1.5">
                                <p className="line-clamp-2 text-sm leading-5 text-gray-700 dark:text-dark-200">
                                    {blog.post.body}
                                </p>
                                <div className="flex items-center justify-between gap-1.5">
                                    <p className="flex items-center gap-1.5 text-xs leading-4 font-semibold text-gray-700 dark:text-dark-200">
                                        <time dateTime={blog.post.published_at}>
                                            {formatDayMonth(
                                                blog.post.published_at,
                                            )}
                                        </time>
                                        {blog.post.reading_minutes !== null && (
                                            <>
                                                <span
                                                    aria-hidden="true"
                                                    className="h-3 border-l border-gray-300 dark:border-dark-700"
                                                />
                                                <span>
                                                    {blog.post.reading_minutes}{' '}
                                                    min read
                                                </span>
                                            </>
                                        )}
                                    </p>
                                    <ExternalLink
                                        href={blog.post.url}
                                        className="hover:underline"
                                    >
                                        Read article
                                    </ExternalLink>
                                </div>
                            </div>
                        </div>
                    </article>
                )}

                <div className="flex items-center justify-between gap-2 rounded-lg border border-gray-200 bg-gray-100 py-2 pr-2 pl-3 dark:border-dark-800 dark:bg-linear-to-r dark:from-dark-800 dark:to-dark-900">
                    <p className="flex min-w-0 items-center gap-2 text-sm leading-5 font-semibold text-gray-900 dark:text-dark-50">
                        <span className="flex size-6 shrink-0 items-center justify-center rounded bg-red-600">
                            <ArkBlogMarkIcon
                                aria-hidden="true"
                                className="h-[15.5px] w-[19px] text-white"
                            />
                        </span>
                        <span className="truncate">ARK Blog</span>
                    </p>
                    <ExternalLink href={blog.url} className="hover:underline">
                        All posts
                    </ExternalLink>
                </div>
            </div>
        </section>
    );
}
