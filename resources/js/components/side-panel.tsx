import { useState } from 'react';
import type { ReactNode, SubmitEvent } from 'react';
import CloseIcon from '@/../images/icons/close.svg?react';
import {
    Sheet,
    SheetClose,
    SheetContent,
    SheetDescription,
    SheetTitle,
} from '@/components/ui/sheet';
import { cn } from '@/lib/utils';

type SidePanelProperties = {
    open: boolean;
    onOpenChange: (open: boolean) => void;
    title: ReactNode;
    description?: string;
    /** Sits right under the title bar, e.g. a step indicator. */
    progress?: ReactNode;
    /** Stays in place under the title bar while the body scrolls. */
    toolbar?: ReactNode;
    /** Where focus lands when the panel opens; the first focusable element by default. */
    onOpenAutoFocus?: (event: Event) => void;
    /** Wraps the panel in a form so the footer buttons can submit it. */
    onSubmit?: (event: SubmitEvent<HTMLFormElement>) => void;
    footer?: ReactNode;
    footerClassName?: string;
    className?: string;
    bodyClassName?: string;
    children: ReactNode;
};

/**
 * A panel that slides in from the right with a title bar, a scrollable body
 * and an optional footer for actions.
 */
export function SidePanel({
    open,
    onOpenChange,
    title,
    description,
    progress,
    toolbar,
    onOpenAutoFocus,
    onSubmit,
    footer,
    footerClassName,
    className,
    bodyClassName,
    children,
}: SidePanelProperties) {
    const content = (
        <>
            <header
                className={cn(
                    'flex h-12 shrink-0 items-center justify-between px-6 py-3',
                    progress === undefined &&
                        'border-b border-gray-300 dark:border-dark-700',
                )}
            >
                <SheetTitle className="text-base leading-6 font-semibold text-gray-900 dark:text-dark-50">
                    {title}
                </SheetTitle>
                <SheetClose className="flex cursor-pointer items-center rounded p-1 text-gray-700 outline-none transition-default hover:bg-gray-200 hover:text-gray-900 focus-visible:ring-3 focus-visible:ring-blue-600/50 dark:text-dark-200 dark:hover:bg-dark-700 dark:hover:text-dark-50">
                    <span className="flex size-4 items-center justify-center">
                        <CloseIcon aria-hidden="true" />
                    </span>
                    <span className="sr-only">Close</span>
                </SheetClose>
            </header>
            {progress}
            <SidePanelBody toolbar={toolbar} className={bodyClassName}>
                {description !== undefined && (
                    <SheetDescription className="px-6 text-sm leading-5 text-gray-700 dark:text-dark-200">
                        {description}
                    </SheetDescription>
                )}
                {children}
            </SidePanelBody>
            {footer !== undefined && (
                <footer
                    className={cn(
                        'flex min-h-17 shrink-0 items-center justify-end gap-2 border-t border-gray-300 px-6 pt-4 pb-[max(--spacing(4),env(safe-area-inset-bottom))] dark:border-dark-700',
                        footerClassName,
                    )}
                >
                    {footer}
                </footer>
            )}
        </>
    );

    return (
        <Sheet open={open} onOpenChange={onOpenChange}>
            <SheetContent
                onOpenAutoFocus={onOpenAutoFocus}
                {...(description === undefined && {
                    'aria-describedby': undefined,
                })}
                showCloseButton={false}
                overlayClassName="bg-gray-900/10 backdrop-blur-md dark:bg-dark-950/75"
                className={cn(
                    'w-full gap-0 border-l-0 bg-white sm:max-w-150 dark:bg-dark-900',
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
            </SheetContent>
        </Sheet>
    );
}

type SidePanelBodyProperties = {
    toolbar?: ReactNode;
    className?: string;
    children: ReactNode;
};

/**
 * The scrollable body, with the toolbar above it divided off once the body
 * scrolls under it. Lives inside the sheet so the scroll state resets every
 * time the panel opens.
 */
function SidePanelBody({
    toolbar,
    className,
    children,
}: SidePanelBodyProperties) {
    const [isScrolled, setIsScrolled] = useState(false);

    return (
        <>
            {toolbar !== undefined && (
                <div className="relative shrink-0">
                    {toolbar}
                    {isScrolled && (
                        <span
                            aria-hidden="true"
                            className="absolute inset-x-3.5 bottom-0 h-px bg-gray-300 dark:bg-dark-700"
                        />
                    )}
                </div>
            )}
            <div
                onScroll={(event) =>
                    setIsScrolled(event.currentTarget.scrollTop > 0)
                }
                className={cn(
                    'flex min-h-0 flex-1 flex-col gap-3 overflow-y-auto overscroll-contain pt-3 pb-6',
                    className,
                )}
            >
                {children}
            </div>
        </>
    );
}
