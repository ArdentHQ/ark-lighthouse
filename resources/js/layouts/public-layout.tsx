import { PublicFooter } from '@/components/public-footer';
import { PublicHeader } from '@/components/public-header';
import { UnclaimedDelegatesNotice } from '@/components/unclaimed-delegates-notice';
import { cn } from '@/lib/utils';

export default function PublicLayout({
    children,
    topSpacing = 'default',
    flushBottomOnMobile = false,
    supportsDarkMode = false,
}: {
    children: React.ReactNode;
    /** Pages that start with a back link use `compact` (12px below the header); `medium` caps the default at 32px. */
    topSpacing?: 'compact' | 'medium' | 'default';
    /** Pages whose last section spans the full width on mobile sit directly on the footer. */
    flushBottomOnMobile?: boolean;
    /** Pages without dark styles keep a light page in dark mode, so their content stays readable. */
    supportsDarkMode?: boolean;
}) {
    return (
        <div
            className={cn(
                'flex min-h-svh flex-col bg-white text-gray-900',
                supportsDarkMode && 'dark:bg-dark-900 dark:text-dark-50',
            )}
        >
            <PublicHeader />
            <UnclaimedDelegatesNotice />
            <main
                className={cn(
                    'mx-auto w-full max-w-7xl flex-1 px-6 pb-6 md:px-10',
                    flushBottomOnMobile && 'max-md:pb-0',
                    {
                        compact: 'pt-3',
                        medium: 'pt-6 md:pt-8',
                        default: 'pt-6 md:pt-8 lg:pt-12',
                    }[topSpacing],
                )}
            >
                {children}
            </main>
            <PublicFooter />
        </div>
    );
}
