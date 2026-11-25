import { useHttp } from '@inertiajs/react';
import { useRef, useState } from 'react';
import type { ComponentType, SVGProps } from 'react';
import { toast } from 'sonner';
import DeleteIcon from '@/../images/icons/delete.svg?react';
import EditIcon from '@/../images/icons/edit.svg?react';
import OptionsIcon from '@/../images/icons/options.svg?react';
import ViewOffIcon from '@/../images/icons/view-off.svg?react';
import ViewIcon from '@/../images/icons/view.svg?react';
import { DeleteReleaseDialog } from '@/components/admin/delete-release-dialog';
import { ReleasePreviewDialog } from '@/components/admin/release-preview-dialog';
import type { PreviewedRelease } from '@/components/admin/release-preview-dialog';
import { UnpublishReleaseDialog } from '@/components/admin/unpublish-release-dialog';
import {
    DropdownMenu,
    DropdownMenuContent,
    DropdownMenuItem,
    DropdownMenuSeparator,
    DropdownMenuTrigger,
} from '@/components/ui/dropdown-menu';
import { useNetworkTerms } from '@/hooks/use-network-terms';
import type { AdminRelease } from '@/types';
import { delegateView } from '@/routes/admin/releases';

type ReleaseActionsMenuProperties = {
    release: AdminRelease;
    onEdit: () => void;
};

type ReleaseActionsMenuItemProperties = {
    icon: ComponentType<SVGProps<SVGSVGElement>>;
    label: string;
    disabled?: boolean;
    onSelect?: () => void;
};

function ReleaseActionsMenuItem({
    icon: Icon,
    label,
    disabled,
    onSelect,
}: ReleaseActionsMenuItemProperties) {
    return (
        <DropdownMenuItem
            disabled={disabled}
            onSelect={onSelect}
            className="mx-1 my-0.5 w-41 cursor-pointer gap-2 rounded-lg px-3 py-2 text-sm leading-5 font-medium text-gray-700 focus:bg-gray-100 focus:text-gray-700 dark:text-dark-200 dark:focus:bg-dark-700 dark:focus:text-dark-50"
        >
            <span className="flex size-4 items-center justify-center">
                <Icon
                    aria-hidden="true"
                    className="text-gray-700 dark:text-current"
                />
            </span>
            {label}
        </DropdownMenuItem>
    );
}

export function ReleaseActionsMenu({
    release,
    onEdit,
}: ReleaseActionsMenuProperties) {
    const triggerRef = useRef<HTMLButtonElement>(null);
    const [isDeleteOpen, setIsDeleteOpen] = useState(false);
    const [isUnpublishOpen, setIsUnpublishOpen] = useState(false);
    const delegateViewRequest = useHttp<
        Record<string, never>,
        PreviewedRelease
    >();
    const [delegateViewData, setDelegateViewData] =
        useState<PreviewedRelease>();
    const [isDelegateViewOpen, setIsDelegateViewOpen] = useState(false);
    const terms = useNetworkTerms();
    const delegateViewFailureMessage = `The ${terms.singular} view could not be loaded. Please try again.`;
    const isDraft = release.status === 'draft';

    function handleViewAsDelegate(): void {
        if (delegateViewRequest.processing) {
            return;
        }

        delegateViewRequest
            .submit(delegateView(release.id))
            .then((result: PreviewedRelease | undefined) => {
                if (result === undefined) {
                    toast.error(delegateViewFailureMessage);

                    return;
                }

                setDelegateViewData(result);
                setIsDelegateViewOpen(true);
            })
            .catch(() => toast.error(delegateViewFailureMessage));
    }

    return (
        <>
            <DropdownMenu modal={false}>
                <DropdownMenuTrigger
                    ref={triggerRef}
                    className="flex size-6 shrink-0 cursor-pointer items-center justify-center rounded text-gray-700 outline-none transition-default hover:bg-gray-200 hover:text-gray-900 focus-visible:ring-3 focus-visible:ring-blue-600/50 dark:text-dark-200 dark:hover:bg-dark-700 dark:hover:text-dark-50"
                >
                    <OptionsIcon aria-hidden="true" />
                    <span className="sr-only">
                        Actions for release {release.version}
                    </span>
                </DropdownMenuTrigger>
                <DropdownMenuContent
                    align="end"
                    className="min-w-0 rounded-lg border-gray-300 bg-white p-0 py-0.5 shadow-[0px_5px_1px_rgba(92,102,114,0.01),0px_3px_1px_rgba(92,102,114,0.05),0px_1px_0.5px_rgba(92,102,114,0.09),0px_0px_0.5px_rgba(92,102,114,0.1)] dark:border-dark-600 dark:bg-dark-900 dark:shadow-[0px_5px_1px_rgba(25,29,34,0.01),0px_3px_1px_rgba(25,29,34,0.05),0px_1px_0.5px_rgba(25,29,34,0.09),0px_0px_0.5px_rgba(25,29,34,0.1)]"
                >
                    {!isDraft && (
                        <ReleaseActionsMenuItem
                            icon={ViewIcon}
                            label={`View as ${terms.singular}`}
                            disabled={delegateViewRequest.processing}
                            onSelect={handleViewAsDelegate}
                        />
                    )}
                    <ReleaseActionsMenuItem
                        icon={EditIcon}
                        label="Edit release"
                        onSelect={onEdit}
                    />
                    {!isDraft && (
                        <ReleaseActionsMenuItem
                            icon={ViewOffIcon}
                            label="Unpublish"
                            onSelect={() => setIsUnpublishOpen(true)}
                        />
                    )}
                    <DropdownMenuSeparator className="mx-0 my-0 bg-gray-300 dark:bg-dark-700" />
                    <ReleaseActionsMenuItem
                        icon={DeleteIcon}
                        label="Delete"
                        onSelect={() => setIsDeleteOpen(true)}
                    />
                </DropdownMenuContent>
            </DropdownMenu>
            <UnpublishReleaseDialog
                release={release}
                open={isUnpublishOpen}
                onOpenChange={setIsUnpublishOpen}
            />
            <DeleteReleaseDialog
                release={release}
                open={isDeleteOpen}
                onOpenChange={setIsDeleteOpen}
            />
            {delegateViewData !== undefined && (
                <ReleasePreviewDialog
                    open={isDelegateViewOpen}
                    onOpenChange={setIsDelegateViewOpen}
                    release={delegateViewData.release}
                    preview={delegateViewData.preview}
                    onCloseAutoFocus={(event) => {
                        event.preventDefault();
                        triggerRef.current?.focus();
                    }}
                />
            )}
        </>
    );
}
