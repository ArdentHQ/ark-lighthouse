import { Heart } from 'lucide-react';
import { cn } from '@/lib/utils';

type PublicFooterDividerProperties = {
    className?: string;
};

export function PublicFooter() {
    return (
        <footer className="border-t border-gray-300 bg-white px-6 py-2 dark:border-dark-700 dark:bg-dark-900">
            <div className="mx-auto flex max-w-300 flex-col gap-2 text-sm leading-5 font-medium text-gray-700 sm:flex-row sm:items-center sm:justify-between dark:text-dark-200">
                <p className="flex flex-col gap-1 sm:flex-row sm:items-center sm:gap-2">
                    <span className="inline-flex items-center gap-1">
                        {new Date().getFullYear()} © Made with
                        <Heart
                            aria-hidden="true"
                            className="size-3.5 fill-current"
                        />
                        <span className="sr-only">love</span>
                        by Ardent
                    </span>
                    <PublicFooterDivider className="max-sm:hidden" />
                    <span>All rights reserved</span>
                </p>

                <p className="flex items-center gap-2">
                    <span>Privacy</span>
                    <PublicFooterDivider />
                    <span>Terms</span>
                </p>
            </div>
        </footer>
    );
}

function PublicFooterDivider({ className }: PublicFooterDividerProperties) {
    return (
        <span
            aria-hidden="true"
            className={cn('h-3 w-px bg-gray-300 dark:bg-dark-700', className)}
        />
    );
}
