import { PublicFooter } from '@/components/public-footer';
import { PublicHeader } from '@/components/public-header';

export default function PublicLayout({
    children,
}: {
    children: React.ReactNode;
}) {
    return (
        <div className="flex min-h-svh flex-col bg-white text-gray-900">
            <PublicHeader />
            <main className="mx-auto w-full max-w-7xl flex-1 px-6 pt-6 pb-6 md:px-10 md:pt-8 lg:pt-12">
                {children}
            </main>
            <PublicFooter />
        </div>
    );
}
