import { useState } from 'react';
import ExternalLinkIcon from '@/../images/icons/external-link.svg?react';
import StatusWarningIcon from '@/../images/icons/status-warning.svg?react';
import { Checkbox } from '@/components/ui/checkbox';
import { formatActivationDate, formatTimeUntil } from '@/lib/dates';
import { releaseTypeLabels } from '@/lib/releases';
import { cn } from '@/lib/utils';
import type {
    MilestoneActivation,
    ReleaseType,
    UpgradeDelegate,
} from '@/types';

export type UpgradeBlockRelease = {
    version: string;
    title: string;
    type: ReleaseType;
    githubUrl: string;
    notesHtml: string;
    changelogHtml: string;
};

type UpgradeBlockProperties = {
    release: UpgradeBlockRelease;
    activation: MilestoneActivation | null;
    delegates: UpgradeDelegate[];
};

type DividerProperties = {
    className?: string;
};

type ReleaseTypeBadgeProperties = {
    type: ReleaseType;
};

type ReleaseSummaryProperties = {
    release: UpgradeBlockRelease;
    activation: MilestoneActivation | null;
};

type UpgradeBlockDelegateRowProperties = {
    delegate: UpgradeDelegate;
};

const markdownClassName =
    'flex flex-col gap-2 [&_a]:font-semibold [&_a]:text-blue-600 [&_a]:underline [&_code]:rounded [&_code]:bg-gray-200 [&_code]:px-1 [&_h1,&_h2,&_h3,&_h4]:font-semibold [&_h1,&_h2,&_h3,&_h4]:text-gray-900 [&_li]:relative [&_li]:pl-3.5 [&_li]:before:absolute [&_li]:before:top-[7px] [&_li]:before:left-0 [&_li]:before:size-1.5 [&_li]:before:rounded-full [&_li]:before:bg-gray-500 [&_li]:before:content-[""] [&_ol]:flex [&_ol]:flex-col [&_ol]:gap-1 [&_strong]:font-semibold [&_strong]:text-gray-900 [&_ul]:flex [&_ul]:flex-col [&_ul]:gap-1';

const dashedRuleClassName =
    'bg-[repeating-linear-gradient(to_right,var(--color-gray-300)_0_2px,transparent_2px_4px)] bg-size-[100%_1px] bg-top bg-no-repeat pt-2';

function Divider({ className }: DividerProperties) {
    return (
        <span
            aria-hidden="true"
            className={cn('w-px shrink-0 bg-gray-300', className)}
        />
    );
}

function ReleaseTypeBadge({ type }: ReleaseTypeBadgeProperties) {
    if (type === 'regular') {
        return (
            <span className="rounded border border-gray-300 bg-gray-50 px-2 py-0.5 text-xs leading-4 font-semibold text-gray-700">
                {releaseTypeLabels.regular}
            </span>
        );
    }

    return (
        <span className="flex items-stretch text-xs leading-4 font-semibold text-yellow-900">
            <span className="flex items-center rounded-l border border-yellow-200 bg-yellow-100 p-1">
                <StatusWarningIcon aria-hidden="true" className="size-3" />
            </span>
            <span className="rounded-r border-y border-r border-yellow-200 bg-gray-50 px-2 py-0.5">
                {releaseTypeLabels.network_upgrade}
            </span>
        </span>
    );
}

function ReleaseSummary({ release, activation }: ReleaseSummaryProperties) {
    const [renderedAt] = useState(() => Date.now());

    return (
        <div className="rounded-t-lg rounded-b-xs bg-white">
            <div className="flex flex-col gap-1.5 p-3 text-sm leading-5 font-semibold text-gray-900 sm:hidden">
                <div className="flex items-center justify-between gap-2">
                    <span>{release.version}</span>
                    <ReleaseTypeBadge type={release.type} />
                </div>
                <div className="flex flex-col gap-2">
                    <h2 className={dashedRuleClassName}>{release.title}</h2>
                    {activation !== null && (
                        <dl className="flex flex-col gap-2 text-xs leading-4 font-medium text-gray-700">
                            <div
                                className={cn(
                                    dashedRuleClassName,
                                    'flex justify-between gap-2',
                                )}
                            >
                                <dt>Activates in</dt>
                                <dd className="flex items-center gap-1.5">
                                    est.{' '}
                                    {formatActivationDate(
                                        activation.activatesAt,
                                    )}{' '}
                                    UTC
                                    <Divider className="h-3" />
                                    {formatTimeUntil(
                                        activation.activatesAt,
                                        renderedAt,
                                    )}
                                </dd>
                            </div>
                            <div
                                className={cn(
                                    dashedRuleClassName,
                                    'flex justify-between gap-2',
                                )}
                            >
                                <dt>Height</dt>
                                <dd>
                                    {activation.height.toLocaleString('en-US')}
                                </dd>
                            </div>
                        </dl>
                    )}
                </div>
            </div>
            <div className="hidden flex-col items-start gap-2 px-4 py-3 sm:flex md-lg:flex-row md-lg:items-end md-lg:justify-between">
                <h2 className="flex items-center gap-3 text-xl leading-8 font-semibold text-gray-900">
                    {release.version}
                    <Divider className="h-6" />
                    {release.title}
                </h2>
                {activation !== null && (
                    <span className="flex text-xs leading-4 font-semibold">
                        <span className="rounded-l border border-gray-300 bg-gray-200 px-2 py-0.75 text-gray-700">
                            Activates in
                        </span>
                        <span className="flex items-center gap-2 rounded-r border-y border-r border-gray-300 bg-gray-50 px-2 py-0.75 text-gray-700">
                            <span className="text-gray-900">
                                {formatTimeUntil(
                                    activation.activatesAt,
                                    renderedAt,
                                )}
                            </span>
                            <Divider className="h-3" />
                            Height {activation.height.toLocaleString('en-US')}
                            <Divider className="h-3" />
                            est. {formatActivationDate(
                                activation.activatesAt,
                            )}{' '}
                            UTC
                        </span>
                    </span>
                )}
            </div>
        </div>
    );
}

function UpgradeBlockDelegateRow({
    delegate,
}: UpgradeBlockDelegateRowProperties) {
    const [isMarked, setIsMarked] = useState(false);

    return (
        <li className="flex items-center justify-between gap-2 rounded border border-gray-300 px-3 py-2">
            <label className="flex cursor-pointer items-center gap-2 text-sm leading-5">
                <Checkbox
                    checked={isMarked}
                    onCheckedChange={(checked) => setIsMarked(checked === true)}
                    className="border-2 border-gray-300"
                />
                <span className="font-semibold text-gray-900">
                    {delegate.username}
                </span>
                {delegate.rank !== null && (
                    <span className="hidden items-center gap-2 text-gray-700 sm:flex">
                        <Divider className="h-3" />#{delegate.rank}
                    </span>
                )}
            </label>
            <span className="rounded border border-gray-300 bg-gray-50 px-2 py-0.5 text-xs leading-4 font-semibold text-gray-700">
                Not updated
            </span>
        </li>
    );
}

export function UpgradeBlock({
    release,
    activation,
    delegates,
}: UpgradeBlockProperties) {
    return (
        <section className="flex flex-col gap-2 bg-blue-100 px-2 pt-3 pb-2 md:rounded-xl">
            <header className="flex items-end justify-between gap-2 px-4 sm:px-3.75 md-lg:items-center">
                <p className="flex flex-col text-sm leading-5 md-lg:flex-row md-lg:items-center md-lg:gap-2">
                    <span className="font-semibold text-blue-900">
                        {delegates.length === 1
                            ? "1 of your delegates hasn't been marked as updated"
                            : `${delegates.length} of your delegates haven't been marked as updated`}
                    </span>
                    <Divider className="hidden h-3 bg-blue-200 md-lg:block" />
                    <span className="font-medium text-gray-700">
                        Update each node, then mark it below.
                    </span>
                </p>
                <span className="hidden shrink-0 sm:flex">
                    <ReleaseTypeBadge type={release.type} />
                </span>
            </header>
            <div className="flex flex-col gap-0.5">
                <ReleaseSummary release={release} activation={activation} />
                <div className="flex flex-col gap-3 rounded-xs bg-white px-2 pt-2 pb-3 text-sm leading-5 sm:px-4">
                    <div className="flex flex-col gap-0.5 rounded bg-gray-200 px-3 py-2">
                        <p className="font-semibold text-gray-900">
                            From the core team:
                        </p>
                        <div
                            className={cn(
                                markdownClassName,
                                'font-medium text-gray-700',
                            )}
                            dangerouslySetInnerHTML={{
                                __html: release.notesHtml,
                            }}
                        />
                    </div>
                    <div className="flex flex-col gap-2">
                        <div
                            className={cn(markdownClassName, 'text-gray-700')}
                            dangerouslySetInnerHTML={{
                                __html: release.changelogHtml,
                            }}
                        />
                        <a
                            href={release.githubUrl}
                            target="_blank"
                            rel="noreferrer"
                            className="flex w-fit items-center gap-2 rounded font-semibold text-blue-600 outline-none hover:text-blue-700 focus-visible:ring-3 focus-visible:ring-blue-600/50"
                        >
                            <span className="sm:hidden">
                                Full release on GitHub
                            </span>
                            <span className="hidden sm:inline">
                                Full release notes and binaries on GitHub
                            </span>
                            <ExternalLinkIcon
                                aria-hidden="true"
                                className="size-3 text-gray-500"
                            />
                        </a>
                    </div>
                </div>
                <div className="flex flex-col gap-3 rounded-t-xs rounded-b-lg bg-white px-4 py-3 sm:px-2">
                    <div className="flex flex-col gap-2">
                        <div className="flex flex-col gap-1 text-sm leading-5 text-gray-700 sm:flex-row sm:items-end sm:justify-between sm:gap-2 sm:px-2.75">
                            <span className="font-semibold">
                                Mark your delegates as updated
                            </span>
                            <span className="font-medium">
                                0 of {delegates.length} updated
                            </span>
                        </div>
                        <ul className="flex flex-col gap-1">
                            {delegates.map((delegate) => (
                                <UpgradeBlockDelegateRow
                                    key={delegate.username}
                                    delegate={delegate}
                                />
                            ))}
                        </ul>
                    </div>
                    <div className="flex sm:justify-end sm:px-2.75">
                        <button
                            type="button"
                            disabled
                            className="w-full cursor-not-allowed rounded bg-gray-200 px-3 py-2 text-sm leading-5 font-semibold text-gray-500 sm:w-auto"
                        >
                            Mark as updated
                        </button>
                    </div>
                </div>
            </div>
        </section>
    );
}
