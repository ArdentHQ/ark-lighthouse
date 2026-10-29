import { PublicFooter } from '@/components/public-footer';
import { PublicHeader } from '@/components/public-header';
import { UnclaimedDelegatesNotice } from '@/components/unclaimed-delegates-notice';
import { cn } from '@/lib/utils';

export default function PublicLayout({
    children,
    compactTop = false,
    flushBottomOnMobile = false,
}: {
    children: React.ReactNode;
    /** Pages that start with a back link sit 12px below the header instead of the roomier default. */
    compactTop?: boolean;
    /** Pages whose last section spans the full width on mobile sit directly on the footer. */
    flushBottomOnMobile?: boolean;
}) {
    return (
        <div className="flex min-h-svh flex-col bg-white text-gray-900">
            <PublicHeader />
            <UnclaimedDelegatesNotice />
            <main
                className={cn(
                    'mx-auto w-full max-w-7xl flex-1 px-6 pb-6 md:px-10',
                    flushBottomOnMobile && 'max-md:pb-0',
                    compactTop ? 'pt-3' : 'pt-6 md:pt-8 lg:pt-12',
                )}
            >
                {children}
            </main>
            <PublicFooter />
        </div>
    );
}
