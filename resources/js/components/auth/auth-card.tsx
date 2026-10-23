import { Link } from '@inertiajs/react';
import type { ReactNode } from 'react';
import ArrowDownSmallIcon from '@/../images/icons/arrow-down-small.svg?react';
import { AuthSlider } from '@/components/auth/auth-slider';
import { cn } from '@/lib/utils';
import { login } from '@/routes';

type AuthCardProperties = {
    title: string;
    description?: string;
    hasBackToLogin?: boolean;
    isTopAligned?: boolean;
    children: ReactNode;
};

const contentClassName = 'mx-auto flex w-full max-w-110 flex-col px-4 sm:px-0';

export function AuthCard({
    title,
    description,
    hasBackToLogin = false,
    isTopAligned = false,
    children,
}: AuthCardProperties) {
    return (
        <div className="mx-auto flex max-w-300 flex-col gap-2 lg:mt-8">
            {hasBackToLogin && (
                <div className="flex md:hidden">
                    <BackToLoginLink />
                </div>
            )}

            <div className="flex flex-col rounded-lg border border-gray-300 bg-white pt-3 pb-4 sm:rounded-xl sm:py-4 md:gap-2 md:p-2 lg:flex-row">
                <div className="hidden md:block lg:w-128 lg:shrink-0 xl:w-auto xl:flex-1">
                    <AuthSlider />
                </div>

                <div
                    className={cn(
                        'relative flex flex-col gap-3 md:p-6 lg:h-137.5 lg:flex-1 lg:py-10 xl:w-122 xl:flex-none',
                        isTopAligned ? 'lg:pt-31.25' : 'lg:justify-center',
                    )}
                >
                    {hasBackToLogin && (
                        <div
                            className={cn(
                                contentClassName,
                                'hidden items-start md:flex lg:absolute lg:top-4 lg:left-6 lg:mx-0 lg:w-auto',
                            )}
                        >
                            <BackToLoginLink />
                        </div>
                    )}

                    <div className={cn(contentClassName, 'gap-1')}>
                        <h1 className="text-xl leading-8 font-semibold text-gray-900 sm:text-2xl sm:leading-9 sm:font-bold">
                            {title}
                        </h1>
                        {description && (
                            <p className="text-xs leading-4 text-gray-700 sm:text-sm sm:leading-5">
                                {description}
                            </p>
                        )}
                    </div>

                    <hr className="border-gray-300 md:hidden" />

                    <div className={cn(contentClassName, 'gap-4')}>
                        {children}
                    </div>
                </div>
            </div>
        </div>
    );
}

function BackToLoginLink() {
    return (
        <Link
            href={login()}
            className="flex items-center gap-1.5 rounded px-1.5 py-0.5 text-xs leading-4 font-medium text-gray-700 outline-none transition-default hover:bg-gray-200 hover:text-gray-900 focus-visible:ring-3 focus-visible:ring-blue-600/50"
        >
            <span className="flex size-2.5 rotate-90 items-center justify-center">
                <ArrowDownSmallIcon aria-hidden="true" />
            </span>
            Back to Log In
        </Link>
    );
}
