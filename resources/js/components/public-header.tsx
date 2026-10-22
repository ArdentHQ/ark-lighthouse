import { Link, usePage } from '@inertiajs/react';
import menuIcon from '@/../images/icons/menu.svg';
import UsersIcon from '@/../images/icons/users.svg?react';
import AppLogo from '@/components/app-logo';
import { Button } from '@/components/ui/button';
import {
    DropdownMenu,
    DropdownMenuContent,
    DropdownMenuItem,
    DropdownMenuTrigger,
} from '@/components/ui/dropdown-menu';
import { useCurrentUrl } from '@/hooks/use-current-url';
import { cn } from '@/lib/utils';
import { dashboard, home, login } from '@/routes';

export function PublicHeader() {
    const { auth } = usePage().props;
    const { isCurrentUrl } = useCurrentUrl();

    const isOnDelegates = isCurrentUrl(home());
    const isOnLogin = isCurrentUrl(login());

    return (
        <header className="flex h-13 border-b border-gray-300 bg-white">
            <div className="flex flex-1 items-center justify-between gap-4 py-2 pr-4 pl-6">
                <Link
                    href={home()}
                    aria-label="ARK Lighthouse"
                    className="flex items-center gap-3 rounded-md text-gray-900 outline-none focus-visible:ring-3 focus-visible:ring-blue-600/50"
                >
                    <AppLogo nameClassName="max-sm:hidden" />
                </Link>

                <nav aria-label="Main" className="hidden md:block">
                    <Button
                        asChild
                        variant="outline"
                        className={cn(
                            'h-auto rounded px-3 py-1.5 font-semibold shadow-none transition-default',
                            isOnDelegates
                                ? 'border-blue-200 bg-blue-50 text-blue-600 hover:bg-blue-100 hover:text-blue-600'
                                : 'border-transparent bg-transparent text-gray-700 hover:bg-gray-100 hover:text-gray-900',
                        )}
                    >
                        <Link
                            href={home()}
                            aria-current={isOnDelegates ? 'page' : undefined}
                        >
                            <span className="flex size-4 items-center justify-center">
                                <UsersIcon aria-hidden="true" />
                            </span>
                            Delegates
                        </Link>
                    </Button>
                </nav>

                <DropdownMenu modal={false}>
                    <DropdownMenuTrigger
                        aria-label="Open menu"
                        className="flex cursor-pointer rounded p-1 outline-none transition-default hover:bg-gray-100 focus-visible:ring-3 focus-visible:ring-blue-600/50 md:hidden"
                    >
                        <span className="flex size-4 items-center justify-center">
                            <img
                                src={menuIcon}
                                alt=""
                                width={16.0002}
                                height={10.4625}
                            />
                        </span>
                    </DropdownMenuTrigger>
                    <DropdownMenuContent
                        align="end"
                        sideOffset={9}
                        className="flex min-w-25 flex-col rounded-lg border-gray-300 bg-white p-0 py-0.5 shadow-[0px_5px_1px_rgba(92,102,114,0.01),0px_3px_1px_rgba(92,102,114,0.05),0px_1px_0.5px_rgba(92,102,114,0.09),0px_0px_0.5px_rgba(92,102,114,0.1)]"
                    >
                        <DropdownMenuItem
                            asChild
                            className={cn(
                                'mx-1 my-0.5 cursor-pointer rounded-lg px-3 py-2 leading-5 font-medium text-gray-700 focus:bg-gray-100 focus:text-gray-700',
                                isOnDelegates &&
                                    'bg-gray-200 text-blue-600 focus:bg-gray-200 focus:text-blue-600',
                            )}
                        >
                            <Link
                                href={home()}
                                aria-current={
                                    isOnDelegates ? 'page' : undefined
                                }
                            >
                                Delegates
                            </Link>
                        </DropdownMenuItem>
                    </DropdownMenuContent>
                </DropdownMenu>
            </div>

            <div className="flex items-center border-l border-gray-300 py-2 pr-6 pl-4">
                <Button
                    asChild
                    className={cn(
                        'rounded bg-blue-600 px-3 font-semibold text-white shadow-none transition-default hover:bg-blue-700',
                        isOnLogin &&
                            'bg-gray-200 text-gray-500 hover:bg-gray-200',
                    )}
                >
                    {auth.user ? (
                        <Link href={dashboard()}>Dashboard</Link>
                    ) : (
                        <Link
                            href={login()}
                            aria-current={isOnLogin ? 'page' : undefined}
                        >
                            Log In
                        </Link>
                    )}
                </Button>
            </div>
        </header>
    );
}
