import * as DialogPrimitive from '@radix-ui/react-dialog';
import { useState } from 'react';
import type { SyntheticEvent } from 'react';
import CloseIcon from '@/../images/icons/close.svg?react';
import { UpgradeBlock } from '@/components/dashboard/upgrade-block';
import type { UpgradeBlockRelease } from '@/components/dashboard/upgrade-block';
import { HighlightedText } from '@/components/highlighted-text';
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
                'cursor-pointer rounded-lg px-3 py-1 text-base leading-6 font-semibold outline-none transition-default focus-visible:ring-3 focus-visible:ring-blue-600/50',
                selected
                    ? 'bg-white text-gray-900'
                    : 'text-gray-700 hover:text-gray-900',
            )}
        >
            {label}
        </button>
    );
}

function DelegatePreview({ release, preview }: DelegatePreviewProperties) {
    return (
        <div className="flex flex-col gap-6 overflow-hidden p-4">
            <section
                aria-hidden="true"
                className="flex flex-col gap-0.5 opacity-40"
            >
                <p className="text-2xl leading-9 font-semibold md:text-4xl md:leading-13">
                    <HighlightedText className="px-2.5 md:px-3">
                        Dashboard
                    </HighlightedText>
                </p>
                <p className="text-sm leading-5 font-medium text-gray-700">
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
                className="-mb-4 flex h-24 gap-3 overflow-hidden text-gray-300"
            >
                <div className="flex flex-1 flex-col rounded-t-xl border-x border-t border-gray-300">
                    <p className="px-4 py-2 text-lg leading-7.5 font-semibold">
                        My delegates
                    </p>
                    <div className="flex justify-between border-t border-gray-300 bg-gray-100 px-6 py-2 text-sm leading-5 font-semibold">
                        <span>Rank</span>
                        <span>Delegate</span>
                        <span>Status</span>
                        <span>Current version</span>
                        <span>Action</span>
                    </div>
                </div>
                <div className="hidden w-87 flex-col gap-3 rounded-t-xl border-x border-t border-gray-300 p-2 md:flex">
                    <div className="flex gap-1 rounded-lg bg-gray-100 p-1 text-center text-sm leading-5 font-semibold">
                        <span className="flex-1 rounded bg-white py-1">X</span>
                        <span className="flex-1 py-1">Blog</span>
                    </div>
                    <p className="rounded-lg border border-gray-100 px-3 py-2 text-sm leading-5 font-semibold">
                        @arkecosystem
                    </p>
                </div>
            </div>
        </div>
    );
}

function EmailPreview({ html }: EmailPreviewProperties) {
    const [height, setHeight] = useState<number>();

    function handleLoad(event: SyntheticEvent<HTMLIFrameElement>): void {
        setHeight(
            event.currentTarget.contentDocument?.documentElement.scrollHeight,
        );
    }

    return (
        <iframe
            title="Release email"
            srcDoc={html}
            sandbox="allow-same-origin"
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
                <DialogPrimitive.Content className="fixed inset-0 z-50 flex flex-col overflow-hidden bg-white outline-none data-[state=closed]:animate-out data-[state=closed]:fade-out-0 data-[state=open]:animate-in data-[state=open]:fade-in-0 sm:inset-6 sm:rounded-xl sm:border sm:border-gray-300">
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
                    <div className="min-h-0 flex-1 overflow-y-auto px-4 py-4 sm:px-6">
                        <div className="mx-auto flex max-w-308.5 flex-col">
                            <div className="flex flex-col gap-3 rounded-t-lg border-x border-t border-gray-300 bg-gray-50 px-4 py-3 sm:flex-row sm:items-center sm:justify-between">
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
                                    className="flex w-fit gap-1 rounded-xl bg-gray-200 p-1"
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
                                role="tabpanel"
                                className={cn(
                                    'overflow-hidden rounded-b-lg border border-gray-300',
                                    audience === 'email'
                                        ? 'bg-gray-100'
                                        : 'bg-white',
                                )}
                            >
                                {audience === 'delegate' ? (
                                    <DelegatePreview
                                        release={{
                                            ...release,
                                            notesHtml: preview.notes,
                                            changelogHtml: preview.changelog,
                                        }}
                                        preview={preview}
                                    />
                                ) : (
                                    <EmailPreview html={preview.email} />
                                )}
                            </div>
                        </div>
                    </div>
                    <footer className="flex h-17 shrink-0 items-center justify-end border-t border-gray-300 px-6 py-4">
                        <DialogClose asChild>
                            <Button type="button" variant="secondary">
                                Close preview
                            </Button>
                        </DialogClose>
                    </footer>
                </DialogPrimitive.Content>
            </DialogPortal>
        </Dialog>
    );
}
