import * as DialogPrimitive from '@radix-ui/react-dialog';
import { useState } from 'react';
import type { ReactNode, SyntheticEvent } from 'react';
import ArrowDownIcon from '@/../images/icons/arrow-down.svg?react';
import CloseIcon from '@/../images/icons/close.svg?react';
import ExternalLinkIcon from '@/../images/icons/external-link.svg?react';
import UsersIcon from '@/../images/icons/users.svg?react';
import { UpgradeBlock } from '@/components/dashboard/upgrade-block';
import type { UpgradeBlockRelease } from '@/components/dashboard/upgrade-block';
import { HighlightedText } from '@/components/highlighted-text';
import { Notification } from '@/components/notification';
import { Button } from '@/components/ui/button';
import {
    Dialog,
    DialogClose,
    DialogDescription,
    DialogOverlay,
    DialogPortal,
    DialogTitle,
} from '@/components/ui/dialog';
import { cn } from '@/lib/utils';
import type { ReleasePreview } from '@/types';

type PreviewAudience = 'delegate' | 'email';

type ReleasePreviewDialogProperties = {
    open: boolean;
    onOpenChange: (open: boolean) => void;
    release: Omit<UpgradeBlockRelease, 'notesHtml' | 'changelogHtml'>;
    preview: ReleasePreview;
};

type PreviewAudienceTabProperties = {
    audience: PreviewAudience;
    label: string;
    selected: boolean;
    onSelect: (audience: PreviewAudience) => void;
};

type DelegatePreviewProperties = {
    release: UpgradeBlockRelease;
    preview: ReleasePreview;
};

type PreviewTabPanelProperties = {
    isActive: boolean;
    children: ReactNode;
};

type EmailPreviewProperties = {
    html: string;
};

function PreviewAudienceTab({
    audience,
    label,
    selected,
    onSelect,
}: PreviewAudienceTabProperties) {
    return (
        <button
            type="button"
            role="tab"
            aria-selected={selected}
            onClick={() => onSelect(audience)}
            className={cn(
                'flex-1 cursor-pointer rounded-lg px-3 py-1 text-base leading-6 font-semibold outline-none transition-default focus-visible:ring-3 focus-visible:ring-blue-600/50',
                selected
                    ? 'bg-white text-gray-900'
                    : 'text-gray-700 hover:text-gray-900',
            )}
        >
            {label}
        </button>
    );
}

function PreviewTabPanel({ isActive, children }: PreviewTabPanelProperties) {
    return (
        <div
            role="tabpanel"
            inert={!isActive}
            className={cn(!isActive && 'invisible absolute inset-x-0 top-0')}
        >
            {children}
        </div>
    );
}

function DelegatePreview({ release, preview }: DelegatePreviewProperties) {
    return (
        <div className="flex flex-col gap-4 overflow-hidden pt-4 md:gap-6 md:p-4">
            <section
                aria-hidden="true"
                className="flex flex-col gap-0.5 px-6 md:px-0"
            >
                <p className="text-2xl leading-9 font-semibold md:text-4xl md:leading-13">
                    <HighlightedText muted className="px-2.5 md:px-3">
                        Dashboard
                    </HighlightedText>
                </p>
                <p className="text-sm leading-5 font-medium text-gray-500">
                    Track releases, delegate updates, and upcoming milestones.
                </p>
            </section>
            <UpgradeBlock
                release={release}
                activation={preview.activation}
                delegates={preview.delegates}
            />
            <div
                aria-hidden="true"
                className="-mb-4 hidden h-24 gap-3 overflow-hidden text-gray-300 lg:flex"
            >
                <div className="flex flex-1 flex-col rounded-t-xl border-x border-t border-gray-300">
                    <p className="flex items-center gap-2 px-4 py-2 text-lg leading-7.5 font-semibold">
                        <UsersIcon className="size-5" />
                        My delegates
                    </p>
                    <div className="flex justify-between border-t border-gray-300 bg-gray-100 px-6 py-2 text-sm leading-5 font-semibold">
                        <span className="flex items-center gap-1">
                            Rank
                            <ArrowDownIcon className="size-3 rotate-180" />
                        </span>
                        <span>Delegate</span>
                        <span>Status</span>
                        <span>Current version</span>
                        <span>Action</span>
                    </div>
                </div>
                <div className="flex w-87 flex-col gap-3 rounded-t-xl border-x border-t border-gray-300 p-2">
                    <div className="flex gap-1 rounded-lg bg-gray-100 p-1 text-center text-sm leading-5 font-semibold">
                        <span className="flex-1 rounded bg-white py-1">X</span>
                        <span className="flex-1 py-1">Blog</span>
                    </div>
                    <p className="flex items-center justify-between rounded-lg border border-gray-100 px-3 py-2 text-sm leading-5 font-semibold">
                        @arkecosystem
                        <span className="flex items-center gap-2">
                            Follow
                            <ExternalLinkIcon className="size-3" />
                        </span>
                    </p>
                </div>
            </div>
        </div>
    );
}

function EmailPreview({ html }: EmailPreviewProperties) {
    const [height, setHeight] = useState<number>();

    async function handleLoad(
        event: SyntheticEvent<HTMLIFrameElement>,
    ): Promise<void> {
        const email = event.currentTarget.contentDocument;

        await email?.fonts.ready;
        setHeight(email?.documentElement.scrollHeight);
    }

    return (
        <iframe
            title="Release email"
            srcDoc={html}
            sandbox="allow-same-origin allow-popups allow-popups-to-escape-sandbox"
            onLoad={handleLoad}
            style={{ height }}
            className="block min-h-96 w-full"
        />
    );
}

export function ReleasePreviewDialog({
    open,
    onOpenChange,
    release,
    preview,
}: ReleasePreviewDialogProperties) {
    const [audience, setAudience] = useState<PreviewAudience>('delegate');

    return (
        <Dialog open={open} onOpenChange={onOpenChange}>
            <DialogPortal>
                <DialogOverlay className="bg-gray-900/10 backdrop-blur-md" />
                <DialogPrimitive.Content className="fixed inset-0 z-50 flex flex-col overflow-hidden bg-white outline-none data-[state=closed]:animate-out data-[state=closed]:fade-out-0 data-[state=open]:animate-in data-[state=open]:fade-in-0 md:inset-x-2 md:top-1/2 md:bottom-auto md:max-h-[calc(100%-3rem)] md:-translate-y-1/2 md:rounded-xl md:border md:border-gray-300 2xl:inset-x-6">
                    <header className="flex h-12 shrink-0 items-center justify-between border-b border-gray-300 px-6 py-3">
                        <DialogTitle className="text-base leading-6 font-semibold text-gray-900">
                            Preview
                        </DialogTitle>
                        <DialogClose className="flex cursor-pointer items-center rounded p-1 text-gray-700 outline-none transition-default hover:bg-gray-200 hover:text-gray-900 focus-visible:ring-3 focus-visible:ring-blue-600/50">
                            <span className="flex size-4 items-center justify-center">
                                <CloseIcon />
                            </span>
                            <span className="sr-only">Close</span>
                        </DialogClose>
                    </header>
                    <div className="min-h-0 flex-1 overflow-y-auto md:p-4">
                        <div className="mx-auto flex max-w-308.5 flex-col">
                            {preview.isActivationUnavailable && (
                                <Notification
                                    variant="warning"
                                    title="Activation not shown"
                                    className="mx-6 mt-4 rounded-lg md:mx-0 md:mt-0 md:mb-4"
                                >
                                    Couldn't reach the network to estimate when
                                    the milestone activates, so it's left out of
                                    this preview.
                                </Notification>
                            )}
                            <div className="flex flex-col gap-3 px-6 pt-4 pb-3 sm:flex-row sm:items-center sm:justify-between md:rounded-t-lg md:border-x md:border-t md:border-gray-300 md:bg-gray-50 md:px-4 md:py-3">
                                <div className="flex flex-col gap-0.5">
                                    <p className="text-base leading-6 font-semibold text-gray-900">
                                        Preview as
                                    </p>
                                    <DialogDescription className="text-sm leading-5 text-gray-700">
                                        See how this release will appear on the
                                        delegate dashboard and in email.
                                    </DialogDescription>
                                </div>
                                <div
                                    role="tablist"
                                    className="flex shrink-0 gap-1 rounded-xl bg-gray-200 p-1"
                                >
                                    <PreviewAudienceTab
                                        audience="delegate"
                                        label="Delegate"
                                        selected={audience === 'delegate'}
                                        onSelect={setAudience}
                                    />
                                    <PreviewAudienceTab
                                        audience="email"
                                        label="Email"
                                        selected={audience === 'email'}
                                        onSelect={setAudience}
                                    />
                                </div>
                            </div>
                            <div
                                className={cn(
                                    'relative overflow-hidden border-gray-300 md:rounded-b-lg md:border',
                                    audience === 'email'
                                        ? 'bg-gray-100'
                                        : 'border-t bg-white',
                                )}
                            >
                                <PreviewTabPanel
                                    isActive={audience === 'delegate'}
                                >
                                    <DelegatePreview
                                        release={{
                                            ...release,
                                            notesHtml: preview.notes,
                                            changelogHtml: preview.changelog,
                                        }}
                                        preview={preview}
                                    />
                                </PreviewTabPanel>
                                <PreviewTabPanel
                                    isActive={audience === 'email'}
                                >
                                    <EmailPreview html={preview.email} />
                                </PreviewTabPanel>
                            </div>
                        </div>
                    </div>
                    <footer className="flex h-17 shrink-0 items-center justify-end border-t border-gray-300 px-6 py-4">
                        <DialogClose asChild>
                            <Button
                                type="button"
                                variant="secondary"
                                className="w-full sm:w-auto"
                            >
                                Close preview
                            </Button>
                        </DialogClose>
                    </footer>
                </DialogPrimitive.Content>
            </DialogPortal>
        </Dialog>
    );
}
