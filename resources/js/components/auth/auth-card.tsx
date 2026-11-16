import type { InertiaLinkProps } from '@inertiajs/react';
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
    /** Replaces the default "Back to Log In" link. */
    backAction?: ReactNode;
    isTopAligned?: boolean;
    children: ReactNode;
};

const contentClassName = 'mx-auto flex w-full max-w-110 flex-col px-4 sm:px-0';

export function AuthCard({
    title,
    description,
    hasBackToLogin = false,
    backAction,
    isTopAligned = false,
    children,
}: AuthCardProperties) {
    const back =
        backAction ??
        (hasBackToLogin ? (
            <AuthBackAction href={login()}>Back to Log In</AuthBackAction>
        ) : null);

    return (
        <div className="mx-auto flex max-w-300 flex-col gap-2 lg:mt-8">
            {back && <div className="flex md:hidden">{back}</div>}

            <div className="flex flex-col rounded-lg border border-gray-300 bg-white pt-3 pb-4 sm:rounded-xl sm:py-4 md:gap-2 md:p-2 lg:flex-row dark:border-dark-700 dark:bg-dark-900">
                <div className="hidden md:block lg:w-128 lg:shrink-0 xl:w-auto xl:flex-1">
                    <AuthSlider />
                </div>

                <div
                    className={cn(
                        'relative flex flex-col gap-3 md:p-6 lg:h-137.5 lg:flex-1 lg:py-10 xl:w-122 xl:flex-none',
                        isTopAligned ? 'lg:pt-31.25' : 'lg:justify-center',
                    )}
                >
                    {back && (
                        <div
                            className={cn(
                                contentClassName,
                                'hidden items-start md:flex lg:absolute lg:top-4 lg:left-6 lg:mx-0 lg:w-auto',
                            )}
                        >
                            {back}
                        </div>
                    )}

                    <div className={cn(contentClassName, 'gap-1')}>
                        <h1 className="text-xl leading-8 font-semibold text-gray-900 sm:text-2xl sm:leading-9 sm:font-bold dark:text-dark-50">
                            {title}
                        </h1>
                        {description && (
                            <p className="text-xs leading-4 text-gray-700 sm:text-sm sm:leading-5 dark:text-dark-200">
                                {description}
                            </p>
                        )}
                    </div>

                    <hr className="border-gray-300 md:hidden dark:border-dark-700" />

                    <div className={cn(contentClassName, 'gap-4')}>
                        {children}
                    </div>
                </div>
            </div>
        </div>
    );
}

type AuthBackActionProperties = {
    children: ReactNode;
} & (
    | { href: InertiaLinkProps['href']; onClick?: never }
    | { href?: never; onClick: () => void }
);

const backActionClassName =
    'flex cursor-pointer items-center gap-1.5 rounded px-1.5 py-0.5 text-xs leading-4 font-medium text-gray-700 outline-none transition-default hover:bg-gray-200 hover:text-gray-900 focus-visible:ring-3 focus-visible:ring-blue-600/50 dark:text-dark-200 dark:hover:bg-dark-700 dark:hover:text-dark-50';

/**
 * Small "back" control shown above the auth form, either as a link or as a
 * button that switches state within the same page.
 */
export function AuthBackAction({
    href,
    onClick,
    children,
}: AuthBackActionProperties) {
    const content = (
        <>
            <span className="flex size-2.5 rotate-90 items-center justify-center">
                <ArrowDownSmallIcon aria-hidden="true" />
            </span>
            {children}
        </>
    );

    if (href === undefined) {
        return (
            <button
                type="button"
                onClick={onClick}
                className={backActionClassName}
            >
                {content}
            </button>
        );
    }

    return (
        <Link href={href} className={backActionClassName}>
            {content}
        </Link>
    );
}
