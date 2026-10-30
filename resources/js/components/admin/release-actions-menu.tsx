import { useState } from 'react';
import type { ComponentType, SVGProps } from 'react';
import DeleteIcon from '@/../images/icons/delete.svg?react';
import EditIcon from '@/../images/icons/edit.svg?react';
import OptionsIcon from '@/../images/icons/options.svg?react';
import ViewOffIcon from '@/../images/icons/view-off.svg?react';
import ViewIcon from '@/../images/icons/view.svg?react';
import { UnpublishReleaseDialog } from '@/components/admin/unpublish-release-dialog';
import {
    DropdownMenu,
    DropdownMenuContent,
    DropdownMenuItem,
    DropdownMenuSeparator,
    DropdownMenuTrigger,
} from '@/components/ui/dropdown-menu';
import type { AdminRelease } from '@/types';

type ReleaseActionsMenuProperties = {
    release: AdminRelease;
};

type ReleaseActionsMenuItemProperties = {
    icon: ComponentType<SVGProps<SVGSVGElement>>;
    label: string;
    onSelect?: () => void;
};

function ReleaseActionsMenuItem({
    icon: Icon,
    label,
    onSelect,
}: ReleaseActionsMenuItemProperties) {
    return (
        <DropdownMenuItem
            onSelect={onSelect}
            className="mx-1 my-0.5 w-41 cursor-pointer gap-2 rounded-lg px-3 py-2 text-sm leading-5 font-medium text-gray-700 focus:bg-gray-100 focus:text-gray-700"
        >
            <span className="flex size-4 items-center justify-center">
                <Icon aria-hidden="true" className="text-gray-700" />
            </span>
            {label}
        </DropdownMenuItem>
    );
}

export function ReleaseActionsMenu({ release }: ReleaseActionsMenuProperties) {
    const [isUnpublishOpen, setIsUnpublishOpen] = useState(false);
    const isDraft = release.status === 'draft';

    return (
        <>
            <DropdownMenu modal={false}>
                <DropdownMenuTrigger className="flex size-6 shrink-0 cursor-pointer items-center justify-center rounded text-gray-700 outline-none transition-default hover:bg-gray-200 hover:text-gray-900 focus-visible:ring-3 focus-visible:ring-blue-600/50">
                    <OptionsIcon aria-hidden="true" />
                    <span className="sr-only">
                        Actions for release {release.version}
                    </span>
                </DropdownMenuTrigger>
                <DropdownMenuContent
                    align="end"
                    className="min-w-0 rounded-lg border-gray-300 bg-white p-0 py-0.5 shadow-[0px_5px_1px_rgba(92,102,114,0.01),0px_3px_1px_rgba(92,102,114,0.05),0px_1px_0.5px_rgba(92,102,114,0.09),0px_0px_0.5px_rgba(92,102,114,0.1)]"
                >
                    {!isDraft && (
                        <ReleaseActionsMenuItem
                            icon={ViewIcon}
                            label="View as delegate"
                        />
                    )}
                    <ReleaseActionsMenuItem
                        icon={EditIcon}
                        label="Edit release"
                    />
                    {!isDraft && (
                        <ReleaseActionsMenuItem
                            icon={ViewOffIcon}
                            label="Unpublish"
                            onSelect={() => setIsUnpublishOpen(true)}
                        />
                    )}
                    <DropdownMenuSeparator className="mx-0 my-0 bg-gray-300" />
                    <ReleaseActionsMenuItem icon={DeleteIcon} label="Delete" />
                </DropdownMenuContent>
            </DropdownMenu>
            {!isDraft && (
                <UnpublishReleaseDialog
                    release={release}
                    open={isUnpublishOpen}
                    onOpenChange={setIsUnpublishOpen}
                />
            )}
        </>
    );
}
