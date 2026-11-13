import * as DialogPrimitive from '@radix-ui/react-dialog';
import type { ReactNode, SubmitEvent } from 'react';
import CloseIcon from '@/../images/icons/close.svg?react';
import {
    Dialog,
    DialogClose,
    DialogDescription,
    DialogOverlay,
    DialogPortal,
    DialogTitle,
} from '@/components/ui/dialog';
import { cn } from '@/lib/utils';

type ModalProperties = {
    open: boolean;
    onOpenChange: (open: boolean) => void;
    title: string;
    description?: string;
    /** Wraps the modal in a form so the footer buttons can submit it. */
    onSubmit?: (event: SubmitEvent<HTMLFormElement>) => void;
    footer?: ReactNode;
    className?: string;
    children: ReactNode;
};

/**
 * A dialog with a title bar, a body and an optional footer for actions.
 * Full screen on mobile, centered from the md breakpoint up.
 */
export function Modal({
    open,
    onOpenChange,
    title,
    description,
    onSubmit,
    footer,
    className,
    children,
}: ModalProperties) {
    const content = (
        <>
            <header className="flex h-12 shrink-0 items-center justify-between border-b border-gray-300 px-6 py-3 dark:border-dark-700">
                <DialogTitle className="text-base leading-6 font-semibold text-gray-900 dark:text-dark-50">
                    {title}
                </DialogTitle>
                <DialogClose className="flex cursor-pointer items-center rounded p-1 text-gray-700 outline-none transition-default hover:bg-gray-200 hover:text-gray-900 focus-visible:ring-3 focus-visible:ring-blue-600/50 dark:text-dark-200 dark:hover:bg-dark-700 dark:hover:text-dark-50">
                    <span className="flex size-4 items-center justify-center">
                        <CloseIcon aria-hidden="true" />
                    </span>
                    <span className="sr-only">Close</span>
                </DialogClose>
            </header>
            <div className="flex min-h-0 flex-1 flex-col gap-3 overflow-y-auto px-6 pt-6 pb-6 md:flex-none md:pt-3">
                {description !== undefined && (
                    <DialogDescription className="text-sm leading-5 text-gray-700 dark:text-dark-200">
                        {description}
                    </DialogDescription>
                )}
                {children}
            </div>
            {footer !== undefined && (
                <footer className="flex h-17 shrink-0 items-center justify-end gap-2 border-t border-gray-300 px-6 py-4 dark:border-dark-700">
                    {footer}
                </footer>
            )}
        </>
    );

    return (
        <Dialog open={open} onOpenChange={onOpenChange}>
            <DialogPortal>
                <DialogOverlay className="bg-gray-900/10 backdrop-blur-md dark:bg-dark-950/75" />
                <DialogPrimitive.Content
                    {...(description === undefined && {
                        'aria-describedby': undefined,
                    })}
                    className={cn(
                        'fixed inset-0 z-50 flex flex-col overflow-hidden bg-white outline-none data-[state=closed]:animate-out data-[state=closed]:fade-out-0 data-[state=open]:animate-in data-[state=open]:fade-in-0 md:inset-auto md:top-1/2 md:left-1/2 md:max-h-[calc(100%-2rem)] md:w-[calc(100%-2rem)] md:max-w-150 md:-translate-1/2 md:rounded-xl md:border md:border-gray-300 md:shadow-lg dark:bg-dark-900 dark:md:border-dark-700',
                        className,
                    )}
                >
                    {onSubmit === undefined ? (
                        content
                    ) : (
                        <form
                            onSubmit={onSubmit}
                            className="flex min-h-0 flex-1 flex-col"
                        >
                            {content}
                        </form>
                    )}
                </DialogPrimitive.Content>
            </DialogPortal>
        </Dialog>
    );
}
