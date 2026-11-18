import ExternalLinkIcon from '@/../images/icons/external-link.svg?react';
import HistoryIcon from '@/../images/icons/history.svg?react';
import OptionsIcon from '@/../images/icons/options.svg?react';
import PencilIcon from '@/../images/icons/pencil.svg?react';
import {
    DropdownMenu,
    DropdownMenuContent,
    DropdownMenuItem,
    DropdownMenuSeparator,
    DropdownMenuTrigger,
} from '@/components/ui/dropdown-menu';
import { cn } from '@/lib/utils';
import type { DashboardEarlierRelease } from '@/types';

type EarlierReleasesBlockProperties = {
    releases: DashboardEarlierRelease[];
    /** The release whose update confirmations the user can remove. */
    editableReleaseId?: number;
    onEditUpdateStatus?: () => void;
};

type EarlierReleaseProperties = {
    release: DashboardEarlierRelease;
    onEditUpdateStatus?: () => void;
};

type EarlierReleaseVersionBadgeProperties = {
    version: string;
    className?: string;
};

function EarlierReleaseVersionBadge({
    version,
    className,
}: EarlierReleaseVersionBadgeProperties) {
    return (
        <span
            className={cn(
                'inline-flex min-w-15.5 shrink-0 justify-center self-start rounded border border-gray-300 bg-gray-100 px-2 py-0.5 font-semibold text-gray-700 dark:border-dark-700 dark:bg-dark-800 dark:text-dark-200',
                className,
            )}
        >
            {version}
        </span>
    );
}

function EarlierReleaseActionsMenu({
    release,
    onEditUpdateStatus,
}: EarlierReleaseProperties) {
    if (release.githubUrl === null && onEditUpdateStatus === undefined) {
        return null;
    }

    return (
        <DropdownMenu modal={false}>
            <DropdownMenuTrigger className="flex size-6 shrink-0 cursor-pointer items-center justify-center rounded text-gray-700 outline-none transition-default hover:bg-gray-200 hover:text-gray-900 focus-visible:ring-3 focus-visible:ring-blue-600/50 dark:text-dark-200 dark:hover:bg-dark-800 dark:hover:text-dark-50">
                <OptionsIcon aria-hidden="true" />
                <span className="sr-only">Actions for {release.version}</span>
            </DropdownMenuTrigger>
            <DropdownMenuContent
                align="end"
                className="min-w-0 rounded-lg border-gray-300 bg-white p-0 py-0.5 shadow-[0px_5px_1px_rgba(92,102,114,0.01),0px_3px_1px_rgba(92,102,114,0.05),0px_1px_0.5px_rgba(92,102,114,0.09),0px_0px_0.5px_rgba(92,102,114,0.1)] dark:border-dark-700 dark:bg-dark-900"
            >
                {onEditUpdateStatus !== undefined && (
                    <DropdownMenuItem
                        onSelect={onEditUpdateStatus}
                        className="mx-1 my-0.5 cursor-pointer gap-2 rounded-lg px-3 py-2 text-sm leading-5 font-medium text-gray-700 focus:bg-gray-100 focus:text-gray-700 dark:text-dark-200 dark:focus:bg-dark-800 dark:focus:text-dark-50"
                    >
                        <span className="flex size-4 items-center justify-center">
                            <PencilIcon
                                aria-hidden="true"
                                className="text-gray-700 dark:text-dark-200"
                            />
                        </span>
                        Edit update status
                    </DropdownMenuItem>
                )}
                {onEditUpdateStatus !== undefined &&
                    release.githubUrl !== null && (
                        <DropdownMenuSeparator className="mx-0 my-0 bg-gray-300 dark:bg-dark-700" />
                    )}
                {release.githubUrl !== null && (
                    <DropdownMenuItem
                        asChild
                        className="mx-1 my-0.5 cursor-pointer gap-2 rounded-lg px-3 py-2 text-sm leading-5 font-medium text-gray-700 focus:bg-gray-100 focus:text-gray-700 dark:text-dark-200 dark:focus:bg-dark-800 dark:focus:text-dark-50"
                    >
                        <a
                            href={release.githubUrl}
                            target="_blank"
                            rel="noopener noreferrer"
                        >
                            <span className="flex size-4 items-center justify-center">
                                <ExternalLinkIcon
                                    aria-hidden="true"
                                    className="text-gray-700 dark:text-dark-200"
                                />
                            </span>
                            View on GitHub
                        </a>
                    </DropdownMenuItem>
                )}
            </DropdownMenuContent>
        </DropdownMenu>
    );
}

function EarlierReleaseTimelineItem({
    release,
    onEditUpdateStatus,
}: EarlierReleaseProperties) {
    return (
        <li className="group/release relative flex items-center gap-3 pl-5">
            <span
                aria-hidden="true"
                className="absolute top-0 left-px h-3.25 w-2.25 rounded-bl border-b border-l border-gray-300 dark:border-dark-700"
            />
            <span
                aria-hidden="true"
                className="absolute top-3.25 -bottom-3 left-px border-l border-gray-300 group-last/release:hidden dark:border-dark-700"
            />
            <EarlierReleaseVersionBadge
                version={release.version}
                className="text-sm leading-5"
            />
            <div className="flex min-w-0 flex-1 items-center justify-between gap-2">
                <h3 className="truncate text-sm leading-5 font-semibold text-gray-900 dark:text-dark-50">
                    {release.title}
                </h3>
                <EarlierReleaseActionsMenu
                    release={release}
                    onEditUpdateStatus={onEditUpdateStatus}
                />
            </div>
        </li>
    );
}

function EarlierReleaseCard({
    release,
    onEditUpdateStatus,
}: EarlierReleaseProperties) {
    return (
        <li className="flex flex-col gap-1 rounded-lg border border-gray-300 px-4 py-3 dark:border-dark-700">
            <div className="flex items-start justify-between gap-2">
                <EarlierReleaseVersionBadge
                    version={release.version}
                    className="text-xs leading-4"
                />
                <EarlierReleaseActionsMenu
                    release={release}
                    onEditUpdateStatus={onEditUpdateStatus}
                />
            </div>
            <h3 className="text-sm leading-5 font-semibold text-gray-900 dark:text-dark-50">
                {release.title}
            </h3>
        </li>
    );
}

function EarlierReleasesEmptyState() {
    return (
        <div className="relative flex flex-col gap-0.5 rounded-lg border border-gray-300 px-4 py-3 sm:rounded-t-none sm:rounded-b-lg sm:border-t-0 sm:pt-4 sm:pr-4 sm:pb-4 sm:pl-9 dark:border-dark-700">
            <span
                aria-hidden="true"
                className="absolute top-3 left-4.25 hidden h-3.25 w-2.25 rounded-bl border-b border-l border-gray-300 sm:block dark:border-dark-700"
            />
            <p className="text-sm leading-5 font-semibold text-gray-900 dark:text-dark-50">
                No earlier releases yet
            </p>
            <p className="text-sm leading-5 text-gray-700 dark:text-dark-200">
                Once a newer version is published, past releases and their
                release notes will be listed here.
            </p>
        </div>
    );
}

export function EarlierReleasesBlock({
    releases,
    editableReleaseId,
    onEditUpdateStatus,
}: EarlierReleasesBlockProperties) {
    const isEmpty = releases.length === 0;

    const editHandlerFor = (release: DashboardEarlierRelease) =>
        release.id === editableReleaseId ? onEditUpdateStatus : undefined;

    return (
        <section
            aria-labelledby="earlier-releases-heading"
            className="flex flex-col gap-3 sm:gap-0 sm:rounded-xl sm:border sm:border-gray-300 sm:bg-white sm:p-2 dark:sm:border-dark-700 dark:sm:bg-dark-900"
        >
            <h2
                id="earlier-releases-heading"
                className="flex items-center gap-2 text-base leading-6 font-semibold text-gray-900 max-sm:sr-only sm:rounded-t-lg sm:border sm:border-gray-300 sm:px-4 sm:py-2 md:text-lg md:leading-7.5 dark:text-dark-50 dark:sm:border-dark-700"
            >
                <span className="flex size-4 items-center justify-center md:size-5">
                    <HistoryIcon
                        aria-hidden="true"
                        className={cn(
                            'w-full',
                            isEmpty
                                ? 'text-gray-500 dark:text-dark-500'
                                : 'text-gray-700 dark:text-dark-200',
                        )}
                    />
                </span>
                Earlier Releases
            </h2>

            {isEmpty ? (
                <EarlierReleasesEmptyState />
            ) : (
                <>
                    <ol className="flex flex-col gap-3 sm:hidden">
                        {releases.map((release) => (
                            <EarlierReleaseCard
                                key={release.id}
                                release={release}
                                onEditUpdateStatus={editHandlerFor(release)}
                            />
                        ))}
                    </ol>

                    <ol className="hidden flex-col gap-3 rounded-b-lg border-x border-b border-gray-300 px-4 pt-3 pb-4 sm:flex dark:border-dark-700">
                        {releases.map((release) => (
                            <EarlierReleaseTimelineItem
                                key={release.id}
                                release={release}
                                onEditUpdateStatus={editHandlerFor(release)}
                            />
                        ))}
                    </ol>
                </>
            )}
        </section>
    );
}
