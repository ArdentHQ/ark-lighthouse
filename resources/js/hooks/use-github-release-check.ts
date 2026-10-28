import { useHttp } from '@inertiajs/react';
import { useEffect, useState } from 'react';
import { githubRelease } from '@/routes/admin/releases';

export type GitHubRelease = {
    version: string;
    name: string;
};

export type GitHubReleaseCheck =
    | { status: 'idle' }
    | { status: 'checking' }
    | { status: 'found'; release: GitHubRelease }
    | { status: 'failed'; message: string };

type CheckedUrl = {
    url: string;
    check: GitHubReleaseCheck;
};

const releaseTagPattern =
    /^https:\/\/github\.com\/[\w.-]+\/[\w.-]+\/releases\/tag\/v?([\w.+-]+)$/;

const checkDelay = 500;

const fallbackMessage = 'This release could not be checked on GitHub';

export function versionFromReleaseUrl(url: string): string {
    return releaseTagPattern.exec(url.trim())?.[1] ?? '';
}

/**
 * Looks the release up on GitHub once the URL has stopped changing. Results
 * are keyed by URL so a slow response for an earlier URL is never shown for
 * the current one.
 */
export function useGitHubReleaseCheck(url: string): GitHubReleaseCheck {
    const { submit, cancel } = useHttp<Record<string, never>, GitHubRelease>();
    const [checkedUrl, setCheckedUrl] = useState<CheckedUrl | null>(null);
    const trimmedUrl = url.trim();
    const isCheckable = versionFromReleaseUrl(trimmedUrl) !== '';

    useEffect(() => {
        if (!isCheckable) {
            return;
        }

        let isCurrent = true;

        function settle(check: GitHubReleaseCheck): void {
            if (isCurrent) {
                setCheckedUrl({ url: trimmedUrl, check });
            }
        }

        const timeout = window.setTimeout(() => {
            let failureMessage = fallbackMessage;

            submit(githubRelease({ query: { github_url: trimmedUrl } }), {
                onError: (errors) => {
                    failureMessage = errors.github_url ?? fallbackMessage;
                },
            })
                .then((release: GitHubRelease | undefined) =>
                    settle(
                        release === undefined
                            ? { status: 'failed', message: failureMessage }
                            : { status: 'found', release },
                    ),
                )
                .catch(() =>
                    settle({ status: 'failed', message: failureMessage }),
                );
        }, checkDelay);

        return () => {
            isCurrent = false;
            window.clearTimeout(timeout);
            cancel();
        };
    }, [trimmedUrl, isCheckable, submit, cancel]);

    if (!isCheckable) {
        return { status: 'idle' };
    }

    if (checkedUrl?.url !== trimmedUrl) {
        return { status: 'checking' };
    }

    return checkedUrl.check;
}
