import { useForm, useHttp } from '@inertiajs/react';
import type { ComponentProps, ReactNode, SubmitEvent } from 'react';
import { useId, useState } from 'react';
import { toast } from 'sonner';
import CloseIcon from '@/../images/icons/close.svg?react';
import FileTextCheckIcon from '@/../images/icons/file-text-check.svg?react';
import StatusWarningIcon from '@/../images/icons/status-warning.svg?react';
import { ReleaseMilestoneField } from '@/components/admin/release-milestone-field';
import { ReleaseNotesEditor } from '@/components/admin/release-notes-editor';
import { ReleasePreviewDialog } from '@/components/admin/release-preview-dialog';
import { AuthInput } from '@/components/auth/auth-input';
import { FieldHint } from '@/components/auth/field-hint';
import InputError from '@/components/input-error';
import { Notification } from '@/components/notification';
import { Button } from '@/components/ui/button';
import { Checkbox } from '@/components/ui/checkbox';
import {
    Sheet,
    SheetClose,
    SheetContent,
    SheetDescription,
    SheetTitle,
} from '@/components/ui/sheet';
import { Spinner } from '@/components/ui/spinner';
import { useGitHubReleaseCheck } from '@/hooks/use-github-release-check';
import type { GitHubReleaseCheck } from '@/hooks/use-github-release-check';
import { releaseTypeLabels, versionFromReleaseUrl } from '@/lib/releases';
import { cn } from '@/lib/utils';
import type { MilestoneActivation, ReleasePreview, ReleaseType } from '@/types';
import { preview, store } from '@/routes/admin/releases';
import { store as storeDraft } from '@/routes/admin/releases/drafts';
import type { RouteDefinition } from '@/wayfinder';

type CreateReleasePanelProperties = {
    open: boolean;
    onOpenChange: (open: boolean) => void;
    onSaved: () => void;
    verifiedDelegateCount: number;
    availableMilestones: MilestoneActivation[];
};

type PreviewedRelease = {
    release: ComponentProps<typeof ReleasePreviewDialog>['release'];
    content: ReleasePreview;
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

type ReleaseFieldHintProperties = {
    children: ReactNode;
};

type ReleaseUrlStatusProperties = {
    check: GitHubReleaseCheck;
};

const genericPublishError =
    'Something went wrong while publishing this release. Please try again.';

const previewFailureMessage =
    'The preview could not be loaded. Please try again.';

const releaseTypeHints: Record<ReleaseType, string> = {
    regular: 'Standard release with no protocol activation requirement.',
    network_upgrade:
        'Protocol upgrade that delegates must install before the activation height.',
};

function ReleaseField({ label, htmlFor, children }: ReleaseFieldProperties) {
    return (
        <div className="flex flex-col gap-1">
            <label
                htmlFor={htmlFor}
                className="text-sm leading-5 font-medium text-gray-700"
            >
                {label}
            </label>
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
                    ? 'border-blue-200 bg-gray-200 text-gray-900'
                    : 'border-blue-gray-300 bg-white text-blue-gray-700 hover:bg-gray-100',
            )}
        >
            <input
                type="radio"
                name="type"
                value={value}
                checked={checked}
                onChange={() => onSelect(value)}
                className="size-5 shrink-0 cursor-pointer appearance-none rounded-full border-2 border-gray-300 bg-white outline-none checked:border-6 checked:border-blue-600"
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
        <p className="flex items-center gap-1.5 text-xs leading-4 font-medium text-gray-500">
            <StatusWarningIcon
                aria-hidden="true"
                className="shrink-0 rotate-180"
            />
            {children}
        </p>
    );
}

export function CreateReleasePanel({
    open,
    onOpenChange,
    onSaved,
    verifiedDelegateCount,
    availableMilestones,
}: CreateReleasePanelProperties) {
    const fieldId = useId();
    const form = useForm<ReleaseFormData>({
        github_url: '',
        version: '',
        title: '',
        type: 'regular',
        milestone_heights: availableMilestones
            .slice(0, 1)
            .map((milestone) => milestone.height),
        notes: '',
        notify_delegates: true,
    });

    // A reload returns no milestones while the network is unreachable, so
    // keep the last loaded ones to leave the selection visible.
    const [milestones, setMilestones] = useState(availableMilestones);
    const [publishError, setPublishError] = useState<string>();
    const previewRequest = useHttp<Record<string, never>, ReleasePreview>();
    const [previewedRelease, setPreviewedRelease] =
        useState<PreviewedRelease>();
    const [isPreviewOpen, setIsPreviewOpen] = useState(false);

    if (availableMilestones.length > 0 && availableMilestones !== milestones) {
        setMilestones(availableMilestones);
    }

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

                setPreviewedRelease({ release, content: result });
                setIsPreviewOpen(true);
            })
            .catch(() => toast.error(failureMessage));
    }

    function submitRelease(
        route: RouteDefinition<'post'>,
        successMessage: string,
    ): void {
        form.submit(route, {
            preserveScroll: true,
            onStart: () => setPublishError(undefined),
            onError: (submitErrors) =>
                setPublishError(Object.values(submitErrors)[0]),
            onHttpException: () => {
                setPublishError(genericPublishError);

                return false;
            },
            onNetworkError: () => {
                setPublishError(genericPublishError);

                return false;
            },
            onSuccess: () => {
                onSaved();
                onOpenChange(false);
                toast.success(successMessage);
            },
        });
    }

    function handleSubmit(event: SubmitEvent<HTMLFormElement>): void {
        event.preventDefault();
        submitRelease(store(), 'Release published');
    }

    function handleSaveDraft(): void {
        submitRelease(storeDraft(), 'Draft saved');
    }

    return (
        <Sheet open={open} onOpenChange={onOpenChange}>
            <SheetContent
                showCloseButton={false}
                overlayClassName="bg-gray-900/10 backdrop-blur-md"
                className="w-full gap-0 border-l-0 bg-white sm:max-w-150"
            >
                <form
                    onSubmit={handleSubmit}
                    className="flex min-h-0 flex-1 flex-col"
                >
                    <header className="flex h-12 shrink-0 items-center justify-between border-b border-gray-300 px-6 py-3">
                        <SheetTitle className="text-base leading-6 font-semibold text-gray-900">
                            Create release
                        </SheetTitle>
                        <SheetClose className="flex cursor-pointer items-center rounded p-1 text-gray-700 outline-none transition-default hover:bg-gray-200 hover:text-gray-900 focus-visible:ring-3 focus-visible:ring-blue-600/50">
                            <span className="flex size-4 items-center justify-center">
                                <CloseIcon />
                            </span>
                            <span className="sr-only">Close</span>
                        </SheetClose>
                    </header>
                    <div className="flex min-h-0 flex-1 flex-col gap-3 overflow-y-auto pt-3 pb-6">
                        <SheetDescription className="px-6 text-sm leading-5 text-gray-700">
                            Add release details, choose the release type, and
                            configure notifications.
                        </SheetDescription>
                        <div className="flex flex-col gap-4">
                            <div className="flex flex-col gap-3 px-6">
                                <ReleaseField
                                    label="GitHub release URL"
                                    htmlFor={`${fieldId}-github-url`}
                                >
                                    <AuthInput
                                        id={`${fieldId}-github-url`}
                                        type="url"
                                        value={form.data.github_url}
                                        onChange={(event) =>
                                            handleReleaseUrlChange(
                                                event.target.value,
                                            )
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
                                    <AuthInput
                                        id={`${fieldId}-version`}
                                        value={form.data.version}
                                        onChange={(event) =>
                                            form.setData(
                                                'version',
                                                event.target.value,
                                            )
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
                                    <AuthInput
                                        id={`${fieldId}-title`}
                                        value={form.data.title}
                                        onChange={(event) =>
                                            form.setData(
                                                'title',
                                                event.target.value,
                                            )
                                        }
                                        placeholder="Core release v X.Y.Z"
                                        error={form.errors.title}
                                    />
                                </ReleaseField>
                                <fieldset className="flex flex-col gap-1.5">
                                    <div className="flex flex-col gap-1">
                                        <legend className="text-sm leading-5 font-medium text-gray-700">
                                            Release type
                                        </legend>
                                        <div className="flex flex-col gap-2 sm:flex-row">
                                            <ReleaseTypeOption
                                                value="regular"
                                                label={
                                                    releaseTypeLabels.regular
                                                }
                                                checked={
                                                    form.data.type === 'regular'
                                                }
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
                                                    form.data.type ===
                                                    'network_upgrade'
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
                                            placeholder="Write a message to delegates..."
                                            aria-invalid={
                                                form.errors.notes
                                                    ? true
                                                    : undefined
                                            }
                                        />
                                    </ReleaseField>
                                    <ReleaseFieldHint>
                                        Markdown supported. Shown above the
                                        release notes.
                                    </ReleaseFieldHint>
                                    <InputError message={form.errors.notes} />
                                </div>
                            </div>
                            <hr className="border-gray-300" />
                            <div className="flex flex-col gap-3 px-6">
                                {milestones.length > 0 && (
                                    <ReleaseMilestoneField
                                        milestones={milestones}
                                        value={form.data.milestone_heights}
                                        onChange={(heights) =>
                                            form.setData(
                                                'milestone_heights',
                                                heights,
                                            )
                                        }
                                        error={milestoneError}
                                    />
                                )}
                                <label
                                    htmlFor={`${fieldId}-notify`}
                                    className="flex cursor-pointer items-start justify-between gap-4 rounded-lg border border-gray-300 bg-linear-to-l from-white from-35% to-gray-200 to-97% px-4 py-3 sm:rounded-xl"
                                >
                                    <span className="flex flex-col gap-0.5">
                                        <span className="text-sm leading-5 font-medium text-gray-900">
                                            Email verified delegates when
                                            published
                                        </span>
                                        <span className="text-xs leading-4 text-gray-700">
                                            {verifiedDelegateCount === 1
                                                ? '1 verified delegate will receive this release.'
                                                : `${verifiedDelegateCount} verified delegates will receive this release.`}
                                        </span>
                                    </span>
                                    <Checkbox
                                        id={`${fieldId}-notify`}
                                        checked={form.data.notify_delegates}
                                        onCheckedChange={(checked) =>
                                            form.setData(
                                                'notify_delegates',
                                                checked === true,
                                            )
                                        }
                                    />
                                </label>
                                {publishError !== undefined && (
                                    <Notification
                                        variant="error"
                                        title="Failed to publish release"
                                        onDismiss={() =>
                                            setPublishError(undefined)
                                        }
                                        className="rounded-lg"
                                    >
                                        {publishError}
                                    </Notification>
                                )}
                            </div>
                        </div>
                    </div>
                    <footer className="grid shrink-0 grid-cols-3 gap-2 border-t border-gray-300 px-6 py-4 sm:flex sm:h-17 sm:items-center sm:justify-between">
                        <Button
                            type="button"
                            variant="secondary"
                            disabled={!canPreview}
                            onClick={handlePreview}
                            className="max-sm:order-3"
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
                            <Button
                                type="submit"
                                disabled={!canPublish}
                                className="max-sm:order-4 max-sm:col-span-3"
                            >
                                {form.data.notify_delegates
                                    ? 'Publish & send'
                                    : 'Publish'}
                            </Button>
                        </div>
                    </footer>
                </form>
            </SheetContent>
            {previewedRelease !== undefined && (
                <ReleasePreviewDialog
                    open={isPreviewOpen}
                    onOpenChange={setIsPreviewOpen}
                    release={previewedRelease.release}
                    preview={previewedRelease.content}
                />
            )}
        </Sheet>
    );
}
