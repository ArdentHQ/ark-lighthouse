import { router, useForm, useHttp } from '@inertiajs/react';
import type { ReactNode, SubmitEvent } from 'react';
import { useId, useState } from 'react';
import { toast } from 'sonner';
import FileTextCheckIcon from '@/../images/icons/file-text-check.svg?react';
import StatusWarningIcon from '@/../images/icons/status-warning.svg?react';
import { ReleaseMilestoneField } from '@/components/admin/release-milestone-field';
import { ReleaseNotesEditor } from '@/components/admin/release-notes-editor';
import { ReleasePreviewDialog } from '@/components/admin/release-preview-dialog';
import type { PreviewedRelease } from '@/components/admin/release-preview-dialog';
import { ReleaseStatusBadge } from '@/components/admin/release-status-badge';
import { FieldHint } from '@/components/form/field-hint';
import { Input } from '@/components/form/input';
import { Label } from '@/components/form/label';
import InputError from '@/components/input-error';
import { Notification } from '@/components/notification';
import { SidePanel } from '@/components/side-panel';
import { Button } from '@/components/ui/button';
import { Checkbox } from '@/components/ui/checkbox';
import { SheetClose } from '@/components/ui/sheet';
import { Spinner } from '@/components/ui/spinner';
import { useGitHubReleaseCheck } from '@/hooks/use-github-release-check';
import type { GitHubReleaseCheck } from '@/hooks/use-github-release-check';
import { useNetworkTerms } from '@/hooks/use-network-terms';
import { formatCalendarDate } from '@/lib/dates';
import { releaseTypeLabels, versionFromReleaseUrl } from '@/lib/releases';
import { cn } from '@/lib/utils';
import type {
    AdminRelease,
    MilestoneActivation,
    ReleasePreview,
    ReleaseType,
} from '@/types';
import { sync as syncMilestones } from '@/routes/admin/milestones';
import { preview, publish, store, update } from '@/routes/admin/releases';
import {
    store as storeDraft,
    update as updateDraft,
} from '@/routes/admin/releases/drafts';
import type { RouteDefinition } from '@/wayfinder';

type ReleasePanelProperties = {
    open: boolean;
    onOpenChange: (open: boolean) => void;
    onSaved?: () => void;
    verifiedDelegateCount: number;
    availableMilestones: MilestoneActivation[];
    release?: AdminRelease;
};

type ReleaseFormData = {
    github_url: string;
    version: string;
    title: string;
    type: ReleaseType;
    milestone_heights: number[];
    notes: string;
    notify_delegates: boolean;
};

type ReleaseFieldProperties = {
    label: string;
    htmlFor?: string;
    children: ReactNode;
};

type ReleaseTypeOptionProperties = {
    value: ReleaseType;
    label: string;
    checked: boolean;
    onSelect: (value: ReleaseType) => void;
};

type ReleaseStatusCardProperties = {
    release: AdminRelease;
    verifiedDelegateCount: number;
};

type ReleaseNotifyOptionProperties = {
    id: string;
    title: string;
    description: string;
    checked: boolean;
    onCheckedChange: (checked: boolean) => void;
};

type ReleaseFieldHintProperties = {
    children: ReactNode;
};

type ReleaseUrlStatusProperties = {
    check: GitHubReleaseCheck;
};

const genericSaveError =
    'Something went wrong while saving this release. Please try again.';

const previewFailureMessage =
    'The preview could not be loaded. Please try again.';

const milestoneRefreshError =
    'The milestones could not be refreshed. Please try again.';

function ReleaseField({ label, htmlFor, children }: ReleaseFieldProperties) {
    return (
        <div className="flex flex-col gap-1">
            <Label htmlFor={htmlFor}>{label}</Label>
            {children}
        </div>
    );
}

function ReleaseTypeOption({
    value,
    label,
    checked,
    onSelect,
}: ReleaseTypeOptionProperties) {
    return (
        <label
            className={cn(
                'flex h-9 flex-1 cursor-pointer items-center gap-2 rounded border py-2 pr-3 pl-2 text-sm leading-5 font-semibold transition-default has-focus-visible:ring-3 has-focus-visible:ring-blue-600/50',
                checked
                    ? 'border-blue-200 bg-gray-200 text-gray-900 dark:border-dark-700 dark:bg-dark-950 dark:text-dark-50'
                    : 'border-blue-gray-300 bg-white text-blue-gray-700 hover:bg-gray-100 dark:border-dark-700 dark:bg-dark-900 dark:text-dark-200 dark:hover:bg-dark-800',
            )}
        >
            <input
                type="radio"
                name="type"
                value={value}
                checked={checked}
                onChange={() => onSelect(value)}
                className="size-5 shrink-0 cursor-pointer appearance-none rounded-full border-2 border-gray-300 bg-white outline-none checked:border-6 checked:border-blue-600 dark:border-dark-500 dark:bg-dark-900 dark:checked:border-dark-blue-500 dark:checked:bg-dark-blue-100"
            />
            {label}
        </label>
    );
}

function ReleaseUrlStatus({ check }: ReleaseUrlStatusProperties) {
    if (check.status === 'checking') {
        return (
            <Spinner
                aria-label="Checking release on GitHub"
                className="size-4 text-gray-500"
            />
        );
    }

    if (check.status === 'found') {
        return (
            <FieldHint
                message="Release data fetched"
                icon={<FileTextCheckIcon />}
                className="text-green-700"
                contentClassName="px-2"
            />
        );
    }

    return null;
}

function ReleaseFieldHint({ children }: ReleaseFieldHintProperties) {
    return (
        <p className="flex items-center gap-1.5 text-xs leading-4 font-medium text-gray-500 dark:text-dark-400">
            <StatusWarningIcon
                aria-hidden="true"
                className="shrink-0 rotate-180"
            />
            {children}
        </p>
    );
}

function ReleaseStatusCard({
    release,
    verifiedDelegateCount,
}: ReleaseStatusCardProperties) {
    const terms = useNetworkTerms();
    const isPublished = release.published_at !== null;

    return (
        <div
            className={cn(
                'flex items-start justify-between gap-4 rounded-lg border bg-linear-to-l from-white from-35% to-97% px-4 py-3 sm:rounded-xl dark:from-dark-900 dark:from-0% dark:to-100%',
                isPublished
                    ? 'border-green-200 to-green-100 dark:border-green-900 dark:to-dark-800'
                    : 'border-gray-300 to-gray-200 dark:border-dark-800 dark:to-dark-800',
            )}
        >
            <div className="flex flex-col gap-0.5">
                <p className="text-sm leading-5 font-medium text-gray-900 dark:text-dark-50">
                    Status:{' '}
                    {release.published_at === null
                        ? 'Draft'
                        : `Published ${formatCalendarDate(release.published_at)}`}
                </p>
                <p className="text-xs leading-4 text-gray-700 dark:text-dark-200">
                    {!isPublished
                        ? `Not visible to ${terms.plural}. No notifications have been sent.`
                        : release.notify_delegates
                          ? `Email sent to ${verifiedDelegateCount === 1 ? `1 verified ${terms.singular}` : `${verifiedDelegateCount} verified ${terms.plural}`}`
                          : `No email was sent to ${terms.plural}.`}
                </p>
            </div>
            <ReleaseStatusBadge status={release.status} />
        </div>
    );
}

function ReleaseNotifyOption({
    id,
    title,
    description,
    checked,
    onCheckedChange,
}: ReleaseNotifyOptionProperties) {
    return (
        <label
            htmlFor={id}
            className="flex cursor-pointer items-start justify-between gap-4 rounded-lg border border-gray-300 bg-linear-to-l from-white from-35% to-gray-200 to-97% px-4 py-3 sm:rounded-xl dark:border-dark-800 dark:from-dark-900 dark:from-0% dark:to-dark-800 dark:to-100%"
        >
            <span className="flex flex-col gap-0.5">
                <span className="text-sm leading-5 font-medium text-gray-900 dark:text-dark-50">
                    {title}
                </span>
                <span className="text-xs leading-4 text-gray-700 dark:text-dark-200">
                    {description}
                </span>
            </span>
            <Checkbox
                id={id}
                checked={checked}
                onCheckedChange={(state) => onCheckedChange(state === true)}
            />
        </label>
    );
}

export function ReleasePanel({
    open,
    onOpenChange,
    onSaved,
    verifiedDelegateCount,
    availableMilestones,
    release,
}: ReleasePanelProperties) {
    const terms = useNetworkTerms();
    const fieldId = useId();
    const releaseTypeHints: Record<ReleaseType, string> = {
        regular: 'Standard release with no protocol activation requirement.',
        network_upgrade: `Protocol upgrade that ${terms.plural} must install before the activation height.`,
    };
    const isPublished = release?.status === 'published';
    const form = useForm<ReleaseFormData>({
        github_url: release?.github_url ?? '',
        version: release?.version ?? '',
        title: release?.title ?? '',
        type: release?.type ?? 'regular',
        milestone_heights:
            release?.milestone_heights ??
            availableMilestones
                .slice(0, 1)
                .map((milestone) => milestone.height),
        notes: release?.notes ?? '',
        notify_delegates: release?.notify_delegates ?? true,
    });

    // A reload returns no milestones while the network is unreachable, so
    // keep the last loaded ones to leave the selection visible.
    const [loadedMilestones, setLoadedMilestones] =
        useState(availableMilestones);
    const [publishError, setPublishError] = useState<string>();
    const [isNotifyingChanges, setIsNotifyingChanges] = useState(false);
    const [isRefreshingMilestones, setIsRefreshingMilestones] = useState(false);
    const previewRequest = useHttp<Record<string, never>, ReleasePreview>();
    const [previewedRelease, setPreviewedRelease] =
        useState<PreviewedRelease>();
    const [isPreviewOpen, setIsPreviewOpen] = useState(false);

    if (
        availableMilestones.length > 0 &&
        availableMilestones !== loadedMilestones
    ) {
        setLoadedMilestones(availableMilestones);
    }

    const milestones = [
        ...(release?.milestones ?? []),
        ...loadedMilestones.filter(
            (milestone) =>
                !release?.milestone_heights.includes(milestone.height),
        ),
    ].toSorted((first, second) => first.height - second.height);

    const releaseCheck = useGitHubReleaseCheck(form.data.github_url);
    const releaseUrlError =
        form.errors.github_url ??
        (releaseCheck.status === 'failed' ? releaseCheck.message : undefined);
    const hasReleaseUrlStatus =
        releaseCheck.status === 'checking' || releaseCheck.status === 'found';
    const releaseVersionMismatch =
        releaseCheck.status === 'found' &&
        form.data.version !== '' &&
        form.data.version !== releaseCheck.release.version
            ? `Version does not match the GitHub release (${releaseCheck.release.version})`
            : undefined;

    const milestoneError = Object.entries(form.errors).find(([field]) =>
        field.startsWith('milestone_heights'),
    )?.[1];

    const isComplete = [
        form.data.github_url,
        form.data.version,
        form.data.title,
        form.data.notes,
    ].every((value) => value.trim() !== '');
    const isReadyToSend =
        isComplete &&
        releaseCheck.status === 'found' &&
        releaseVersionMismatch === undefined;
    const canPublish = isReadyToSend && !form.processing;
    const canSaveDraft = form.data.version.trim() !== '' && !form.processing;
    const canPreview = isReadyToSend && !previewRequest.processing;

    function handleReleaseUrlChange(url: string): void {
        const isVersionFollowingUrl =
            form.data.version === versionFromReleaseUrl(form.data.github_url);

        form.setData((data) => ({
            ...data,
            github_url: url,
            version: isVersionFollowingUrl
                ? versionFromReleaseUrl(url)
                : data.version,
        }));
    }

    function handlePreview(): void {
        let failureMessage = previewFailureMessage;
        const release = {
            version: form.data.version,
            title: form.data.title,
            type: form.data.type,
            githubUrl: form.data.github_url,
        };

        previewRequest.transform(() => form.data);
        previewRequest
            .submit(preview(), {
                onError: (errors) => {
                    failureMessage =
                        Object.values(errors)[0] ?? previewFailureMessage;
                },
            })
            .then((result: ReleasePreview | undefined) => {
                if (result === undefined) {
                    toast.error(failureMessage);

                    return;
                }

                setPreviewedRelease({ release, preview: result });
                setIsPreviewOpen(true);
            })
            .catch(() => toast.error(failureMessage));
    }

    function handleRefreshMilestones(): void {
        const isFirstMilestoneChoice =
            release === undefined && milestones.length === 0;

        router.post(syncMilestones(), undefined, {
            only: ['availableMilestones'],
            preserveScroll: true,
            onStart: () => setIsRefreshingMilestones(true),
            onFinish: () => setIsRefreshingMilestones(false),
            onSuccess: (page) => {
                const refreshedMilestones = page.props
                    .availableMilestones as MilestoneActivation[];
                const selectableHeights = new Set([
                    ...(release?.milestone_heights ?? []),
                    ...refreshedMilestones.map((milestone) => milestone.height),
                ]);

                setLoadedMilestones(refreshedMilestones);
                form.setData((data) => ({
                    ...data,
                    milestone_heights: isFirstMilestoneChoice
                        ? refreshedMilestones
                              .slice(0, 1)
                              .map((milestone) => milestone.height)
                        : data.milestone_heights.filter((height) =>
                              selectableHeights.has(height),
                          ),
                }));
            },
            onHttpException: () => {
                toast.error(milestoneRefreshError);

                return false;
            },
            onNetworkError: () => {
                toast.error(milestoneRefreshError);

                return false;
            },
        });
    }

    function submitRelease(
        route: RouteDefinition<'post'> | RouteDefinition<'put'>,
        successMessage: string,
    ): void {
        form.submit(route, {
            preserveScroll: true,
            onStart: () => setPublishError(undefined),
            onError: (submitErrors) =>
                setPublishError(Object.values(submitErrors)[0]),
            onHttpException: () => {
                setPublishError(genericSaveError);

                return false;
            },
            onNetworkError: () => {
                setPublishError(genericSaveError);

                return false;
            },
            onSuccess: () => {
                onSaved?.();
                onOpenChange(false);
                toast.success(successMessage);
            },
        });
    }

    function handleSubmit(event: SubmitEvent<HTMLFormElement>): void {
        event.preventDefault();

        if (release === undefined) {
            submitRelease(store(), 'Release published');
        } else if (isPublished) {
            form.transform((data) => ({
                ...data,
                notify_update: isNotifyingChanges,
            }));
            submitRelease(
                update(release.id),
                isNotifyingChanges
                    ? `Release updated, emailing ${terms.plural}`
                    : 'Release updated',
            );
        } else {
            submitRelease(publish(release.id), 'Release published');
        }
    }

    function handleSaveDraft(): void {
        submitRelease(
            release === undefined ? storeDraft() : updateDraft(release.id),
            'Draft saved',
        );
    }

    return (
        <>
            <SidePanel
                open={open}
                onOpenChange={onOpenChange}
                title={isPublished ? 'Edit release' : 'Create release'}
                description={
                    isPublished
                        ? `Changes will be visible to ${terms.plural} immediately after saving.`
                        : 'Add release details, choose the release type, and configure notifications.'
                }
                onSubmit={handleSubmit}
                footerClassName={cn(
                    'grid h-auto sm:flex sm:h-17',
                    isPublished ? 'grid-cols-2' : 'grid-cols-3',
                )}
                footer={
                    <>
                        <Button
                            type="button"
                            variant="secondary"
                            disabled={!canPreview}
                            onClick={handlePreview}
                            className="max-sm:order-3 sm:mr-auto"
                        >
                            Preview
                        </Button>
                        <div className="contents sm:flex sm:gap-2">
                            <SheetClose asChild>
                                <Button
                                    type="button"
                                    variant="secondary"
                                    className="max-sm:order-1"
                                >
                                    Cancel
                                </Button>
                            </SheetClose>
                            {!isPublished && (
                                <Button
                                    type="button"
                                    variant="secondary"
                                    disabled={!canSaveDraft}
                                    onClick={handleSaveDraft}
                                    aria-label="Save as draft"
                                    className="max-sm:order-2"
                                >
                                    <span className="sm:hidden">Draft</span>
                                    <span className="max-sm:hidden">
                                        Save as draft
                                    </span>
                                </Button>
                            )}
                            <Button
                                type="submit"
                                disabled={!canPublish}
                                className={cn(
                                    'max-sm:order-4',
                                    isPublished
                                        ? 'max-sm:col-span-2'
                                        : 'max-sm:col-span-3',
                                )}
                            >
                                {isPublished
                                    ? 'Save changes'
                                    : form.data.notify_delegates
                                      ? 'Publish & send'
                                      : 'Publish'}
                            </Button>
                        </div>
                    </>
                }
            >
                <div className="flex flex-col gap-4">
                    <div className="flex flex-col gap-3 px-6">
                        {release !== undefined && (
                            <ReleaseStatusCard
                                release={release}
                                verifiedDelegateCount={verifiedDelegateCount}
                            />
                        )}
                        <ReleaseField
                            label="GitHub release URL"
                            htmlFor={`${fieldId}-github-url`}
                        >
                            <Input
                                id={`${fieldId}-github-url`}
                                type="url"
                                value={form.data.github_url}
                                onChange={(event) =>
                                    handleReleaseUrlChange(event.target.value)
                                }
                                placeholder="https://github.com/org/repo/releases/tag/x.x.x"
                                error={releaseUrlError}
                                status={
                                    hasReleaseUrlStatus ? (
                                        <ReleaseUrlStatus
                                            check={releaseCheck}
                                        />
                                    ) : undefined
                                }
                            />
                        </ReleaseField>
                        <ReleaseField
                            label="Version"
                            htmlFor={`${fieldId}-version`}
                        >
                            <Input
                                id={`${fieldId}-version`}
                                value={form.data.version}
                                onChange={(event) =>
                                    form.setData('version', event.target.value)
                                }
                                placeholder="Enter version"
                                error={
                                    form.errors.version ??
                                    releaseVersionMismatch
                                }
                            />
                        </ReleaseField>
                        <ReleaseField
                            label="Title"
                            htmlFor={`${fieldId}-title`}
                        >
                            <Input
                                id={`${fieldId}-title`}
                                value={form.data.title}
                                onChange={(event) =>
                                    form.setData('title', event.target.value)
                                }
                                placeholder={`${terms.software} release v X.Y.Z`}
                                error={form.errors.title}
                            />
                        </ReleaseField>
                        <fieldset className="flex flex-col gap-1.5">
                            <div className="flex flex-col gap-1">
                                <legend className="text-sm leading-5 font-medium text-gray-700 dark:text-dark-200">
                                    Release type
                                </legend>
                                <div className="flex flex-col gap-2 sm:flex-row">
                                    <ReleaseTypeOption
                                        value="regular"
                                        label={releaseTypeLabels.regular}
                                        checked={form.data.type === 'regular'}
                                        onSelect={(type) =>
                                            form.setData('type', type)
                                        }
                                    />
                                    <ReleaseTypeOption
                                        value="network_upgrade"
                                        label={
                                            releaseTypeLabels.network_upgrade
                                        }
                                        checked={
                                            form.data.type === 'network_upgrade'
                                        }
                                        onSelect={(type) =>
                                            form.setData('type', type)
                                        }
                                    />
                                </div>
                            </div>
                            <ReleaseFieldHint>
                                {releaseTypeHints[form.data.type]}
                            </ReleaseFieldHint>
                            <InputError message={form.errors.type} />
                        </fieldset>
                        <div className="flex flex-col gap-1.5">
                            <ReleaseField
                                label="Team notes"
                                htmlFor={`${fieldId}-notes`}
                            >
                                <ReleaseNotesEditor
                                    id={`${fieldId}-notes`}
                                    value={form.data.notes}
                                    onChange={(notes) =>
                                        form.setData('notes', notes)
                                    }
                                    placeholder={`Write a message to ${terms.plural}...`}
                                    aria-invalid={
                                        form.errors.notes ? true : undefined
                                    }
                                />
                            </ReleaseField>
                            <ReleaseFieldHint>
                                Markdown supported. Shown above the release
                                notes.
                            </ReleaseFieldHint>
                            <InputError message={form.errors.notes} />
                        </div>
                    </div>
                    <hr className="border-gray-300 dark:border-dark-700" />
                    <div className="flex flex-col gap-3 px-6">
                        <ReleaseMilestoneField
                            milestones={milestones}
                            value={form.data.milestone_heights}
                            onChange={(heights) =>
                                form.setData('milestone_heights', heights)
                            }
                            onRefresh={handleRefreshMilestones}
                            isRefreshing={isRefreshingMilestones}
                            error={milestoneError}
                        />
                        {isPublished ? (
                            <ReleaseNotifyOption
                                id={`${fieldId}-notify`}
                                title={`Notify ${terms.plural} about these changes`}
                                description={`Send an email to verified ${terms.plural} after saving.`}
                                checked={isNotifyingChanges}
                                onCheckedChange={setIsNotifyingChanges}
                            />
                        ) : (
                            <ReleaseNotifyOption
                                id={`${fieldId}-notify`}
                                title={`Email verified ${terms.plural} when published`}
                                description={
                                    verifiedDelegateCount === 1
                                        ? `1 verified ${terms.singular} will receive this release.`
                                        : `${verifiedDelegateCount} verified ${terms.plural} will receive this release.`
                                }
                                checked={form.data.notify_delegates}
                                onCheckedChange={(checked) =>
                                    form.setData('notify_delegates', checked)
                                }
                            />
                        )}
                        {publishError !== undefined && (
                            <Notification
                                variant="error"
                                title={
                                    isPublished
                                        ? 'Failed to save release'
                                        : 'Failed to publish release'
                                }
                                onDismiss={() => setPublishError(undefined)}
                                className="rounded-lg"
                            >
                                {publishError}
                            </Notification>
                        )}
                    </div>
                </div>
            </SidePanel>
            {previewedRelease !== undefined && (
                <ReleasePreviewDialog
                    open={isPreviewOpen}
                    onOpenChange={setIsPreviewOpen}
                    release={previewedRelease.release}
                    preview={previewedRelease.preview}
                />
            )}
        </>
    );
}
