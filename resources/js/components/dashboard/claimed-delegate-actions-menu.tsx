import DeleteIcon from '@/../images/icons/delete.svg?react';
import ExternalLinkIcon from '@/../images/icons/external-link.svg?react';
import OptionsIcon from '@/../images/icons/options.svg?react';
import { delegateName } from '@/components/delegates/delegate-name';
import {
    DropdownMenu,
    DropdownMenuContent,
    DropdownMenuItem,
    DropdownMenuSeparator,
    DropdownMenuTrigger,
} from '@/components/ui/dropdown-menu';
import type { ClaimedDelegate } from '@/types';

type ClaimedDelegateActionsMenuProperties = {
    delegate: ClaimedDelegate;
    onUnclaim: () => void;
};

export function ClaimedDelegateActionsMenu({
    delegate,
    onUnclaim,
}: ClaimedDelegateActionsMenuProperties) {
    return (
        <DropdownMenu modal={false}>
            <DropdownMenuTrigger className="flex size-6 shrink-0 cursor-pointer items-center justify-center rounded text-gray-700 outline-none transition-default hover:bg-gray-200 hover:text-gray-900 focus-visible:ring-3 focus-visible:ring-blue-600/50 dark:text-dark-200 dark:hover:bg-dark-800 dark:hover:text-dark-50">
                <OptionsIcon aria-hidden="true" />
                <span className="sr-only">
                    Actions for {delegateName(delegate)}
                </span>
            </DropdownMenuTrigger>
            <DropdownMenuContent
                align="end"
                className="min-w-0 rounded-lg border-gray-300 bg-white p-0 py-0.5 shadow-[0px_5px_1px_rgba(92,102,114,0.01),0px_3px_1px_rgba(92,102,114,0.05),0px_1px_0.5px_rgba(92,102,114,0.09),0px_0px_0.5px_rgba(92,102,114,0.1)] dark:border-dark-700 dark:bg-dark-900"
            >
                <DropdownMenuItem
                    asChild
                    className="mx-1 my-0.5 cursor-pointer gap-2 rounded-lg px-3 py-2 text-sm leading-5 font-medium text-gray-700 focus:bg-gray-100 focus:text-gray-700 dark:text-dark-200 dark:focus:bg-dark-800 dark:focus:text-dark-50"
                >
                    <a
                        href={delegate.explorer_url}
                        target="_blank"
                        rel="noopener noreferrer"
                    >
                        <span className="flex size-4 items-center justify-center">
                            <ExternalLinkIcon
                                aria-hidden="true"
                                className="text-gray-700 dark:text-dark-200"
                            />
                        </span>
                        View on ARK Scan
                    </a>
                </DropdownMenuItem>
                <DropdownMenuSeparator className="mx-0 my-0 bg-gray-300 dark:bg-dark-700" />
                <DropdownMenuItem
                    onSelect={onUnclaim}
                    className="mx-1 my-0.5 cursor-pointer gap-2 rounded-lg px-3 py-2 text-sm leading-5 font-medium text-red-400 focus:bg-gray-100 focus:text-red-400 dark:focus:bg-dark-800"
                >
                    <span className="flex size-4 items-center justify-center">
                        <DeleteIcon
                            aria-hidden="true"
                            className="text-red-400"
                        />
                    </span>
                    Unclaim
                </DropdownMenuItem>
            </DropdownMenuContent>
        </DropdownMenu>
    );
}
