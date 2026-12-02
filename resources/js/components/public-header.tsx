import type { InertiaLinkProps } from '@inertiajs/react';
import { Link, router, usePage } from '@inertiajs/react';
import { useId } from 'react';
import ColorBucketIcon from '@/../images/icons/color-bucket.svg?react';
import LogoutIcon from '@/../images/icons/logout.svg?react';
import MenuIcon from '@/../images/icons/menu.svg?react';
import MoonIcon from '@/../images/icons/moon.svg?react';
import SunIcon from '@/../images/icons/sun.svg?react';
import UsersIcon from '@/../images/icons/users.svg?react';
import AppLogo from '@/components/app-logo';
import { NotificationsDropdown } from '@/components/notifications/notifications-dropdown';
import { Button } from '@/components/ui/button';
import {
    DropdownMenu,
    DropdownMenuContent,
    DropdownMenuItem,
    DropdownMenuTrigger,
} from '@/components/ui/dropdown-menu';
import {
    Tooltip,
    TooltipContent,
    TooltipTrigger,
} from '@/components/ui/tooltip';
import { useAppearance } from '@/hooks/use-appearance';
import type { ResolvedAppearance } from '@/hooks/use-appearance';
import { useCurrentUrl } from '@/hooks/use-current-url';
import { useNetworkTerms } from '@/hooks/use-network-terms';
import { capitalise, cn } from '@/lib/utils';
import type { NetworkTerms } from '@/types';
import { dashboard, home, login, logout } from '@/routes';
import {
    delegates as adminDelegates,
    overview as adminOverview,
    releases as adminReleases,
} from '@/routes/admin';
import { index as delegatesIndex } from '@/routes/delegates';
import { edit as editSettings } from '@/routes/settings';

type NavigationItem = {
    title: string;
    href: NonNullable<InertiaLinkProps['href']> | null;
    /** Explains why the item is disabled. */
    hint?: string;
};

type NavigationItemProperties = {
    item: NavigationItem;
    isActive: boolean;
};

type ThemeOption = {
    appearance: ResolvedAppearance;
    label: string;
    Icon: typeof SunIcon;
};

const THEME_OPTIONS: ThemeOption[] = [
    { appearance: 'light', label: 'Light theme', Icon: SunIcon },
    { appearance: 'dark', label: 'Dark theme', Icon: MoonIcon },
];

function guestNavigationItems(terms: NetworkTerms): NavigationItem[] {
    return [{ title: capitalise(terms.plural), href: home() }];
}

function userNavigationItems(
    hasDelegates: boolean,
    terms: NetworkTerms,
): NavigationItem[] {
    return [
        hasDelegates
            ? { title: 'Dashboard', href: dashboard() }
            : {
                  title: 'Dashboard',
                  href: null,
                  hint: `Claim a ${terms.singular} to access the dashboard.`,
              },
        { title: capitalise(terms.plural), href: delegatesIndex() },
        { title: 'Settings', href: editSettings() },
    ];
}

function adminNavigationItems(terms: NetworkTerms): NavigationItem[] {
    return [
        { title: 'Overview', href: adminOverview() },
        { title: capitalise(terms.plural), href: adminDelegates() },
        { title: 'Releases', href: adminReleases() },
        { title: 'Settings', href: editSettings() },
    ];
}

function navigationItemsFor(
    isAdmin: boolean,
    isLoggedIn: boolean,
    hasDelegates: boolean,
    terms: NetworkTerms,
): NavigationItem[] {
    if (isAdmin) {
        return adminNavigationItems(terms);
    }

    return isLoggedIn
        ? userNavigationItems(hasDelegates, terms)
        : guestNavigationItems(terms);
}

function AccountNavigationItem({ item, isActive }: NavigationItemProperties) {
    const className =
        'rounded border border-transparent px-3 py-1.5 text-sm leading-5 font-semibold text-gray-700 dark:text-dark-200';

    if (item.href === null) {
        const disabledItem = (
            <span
                aria-disabled="true"
                tabIndex={item.hint === undefined ? undefined : 0}
                className={cn(
                    className,
                    'cursor-not-allowed opacity-50 outline-none focus-visible:ring-3 focus-visible:ring-blue-600/50',
                )}
            >
                {item.title}
            </span>
        );

        if (item.hint === undefined) {
            return disabledItem;
        }

        return (
            <Tooltip>
                <TooltipTrigger asChild>{disabledItem}</TooltipTrigger>
                <TooltipContent className="max-w-none">
                    {item.hint}
                </TooltipContent>
            </Tooltip>
        );
    }

    return (
        <Link
            href={item.href}
            aria-current={isActive ? 'page' : undefined}
            className={cn(
                className,
                'outline-none transition-default hover:bg-gray-200 hover:text-gray-900 focus-visible:ring-3 focus-visible:ring-blue-600/50 dark:hover:bg-dark-700 dark:hover:text-dark-50',
                isActive &&
                    'border-blue-200 bg-blue-50 text-blue-600 hover:bg-blue-100 hover:text-blue-600 dark:border-dark-700 dark:bg-dark-950 dark:text-dark-50 dark:hover:bg-dark-950 dark:hover:text-dark-50',
            )}
        >
            {item.title}
        </Link>
    );
}

function MobileNavigationItem({ item, isActive }: NavigationItemProperties) {
    const className = cn(
        'mx-1 my-0.5 cursor-pointer rounded-lg px-3 py-2 leading-5 font-medium text-gray-700 focus:bg-gray-100 focus:text-gray-700 dark:text-dark-200 dark:focus:bg-dark-800 dark:focus:text-dark-50',
        isActive &&
            'bg-gray-200 text-blue-600 focus:bg-gray-200 focus:text-blue-600 dark:bg-dark-950 dark:text-dark-50 dark:focus:bg-dark-950 dark:focus:text-dark-50',
    );

    if (item.href === null) {
        return (
            <DropdownMenuItem disabled className={className}>
                {item.title}
            </DropdownMenuItem>
        );
    }

    return (
        <DropdownMenuItem asChild className={className}>
            <Link href={item.href} aria-current={isActive ? 'page' : undefined}>
                {item.title}
            </Link>
        </DropdownMenuItem>
    );
}

/**
 * The icon swaps through the `dark` class, which is applied before hydration,
 * so the server-rendered markup matches the client.
 */
const ICON_BUTTON_CLASS_NAME =
    'flex size-8 cursor-pointer items-center justify-center rounded border border-gray-300 text-gray-700 outline-none transition-default hover:bg-gray-200 hover:text-gray-900 focus-visible:ring-3 focus-visible:ring-blue-600/50 dark:border-dark-700 dark:text-dark-200 dark:hover:bg-dark-700 dark:hover:text-dark-50';

type ThemeToggleButtonProperties = {
    className?: string;
};

function ThemeToggleButton({ className }: ThemeToggleButtonProperties) {
    const { resolvedAppearance, updateAppearance } = useAppearance();

    const handleToggle = () => {
        updateAppearance(resolvedAppearance === 'dark' ? 'light' : 'dark');
    };

    return (
        <button
            type="button"
            aria-label="Toggle theme"
            onClick={handleToggle}
            className={cn(ICON_BUTTON_CLASS_NAME, className)}
        >
            <span className="flex size-4 items-center justify-center">
                <SunIcon aria-hidden="true" className="dark:hidden" />
                <MoonIcon aria-hidden="true" className="hidden dark:block" />
            </span>
        </button>
    );
}

type MobileThemeOptionProperties = {
    option: ThemeOption;
    isSelected: boolean;
    onSelect: (appearance: ResolvedAppearance) => void;
};

function MobileThemeOption({
    option,
    isSelected,
    onSelect,
}: MobileThemeOptionProperties) {
    const { Icon } = option;

    const handleSelect = (event: Event) => {
        event.preventDefault();
        onSelect(option.appearance);
    };

    return (
        <DropdownMenuItem
            role="menuitemradio"
            aria-checked={isSelected}
            aria-label={option.label}
            onSelect={handleSelect}
            className={cn(
                'cursor-pointer rounded p-1.5 text-gray-700 focus:bg-gray-100 focus:text-gray-900 dark:text-dark-200 dark:focus:bg-dark-900 dark:focus:text-dark-50',
                isSelected &&
                    'rounded-md bg-white text-gray-900 focus:bg-white focus-visible:ring-2 focus-visible:ring-blue-600/50 dark:bg-dark-800 dark:text-dark-50 dark:focus:bg-dark-800',
            )}
        >
            <Icon aria-hidden="true" className="size-3 text-current" />
        </DropdownMenuItem>
    );
}

function MobileThemeSwitcher() {
    const { resolvedAppearance, updateAppearance } = useAppearance();
    const labelId = useId();

    return (
        <div className="border-t border-gray-300 px-1 py-0.5 dark:border-dark-700">
            <div className="flex h-9 items-center justify-between gap-4 px-3 py-2">
                <span
                    id={labelId}
                    className="flex items-center gap-2 text-sm leading-5 font-medium text-gray-700 dark:text-dark-200"
                >
                    <span className="flex size-4 items-center justify-center">
                        <ColorBucketIcon aria-hidden="true" />
                    </span>
                    Theme
                </span>
                <div
                    role="group"
                    aria-labelledby={labelId}
                    className="flex gap-1 rounded-lg bg-gray-200 p-0.5 dark:bg-dark-950"
                >
                    {THEME_OPTIONS.map((option) => (
                        <MobileThemeOption
                            key={option.appearance}
                            option={option}
                            isSelected={
                                option.appearance === resolvedAppearance
                            }
                            onSelect={updateAppearance}
                        />
                    ))}
                </div>
            </div>
        </div>
    );
}

export function PublicHeader() {
    const { props, component } = usePage();
    const { auth } = props;
    const terms = useNetworkTerms();
    const { isCurrentUrl } = useCurrentUrl();

    const isAdmin = auth.permissions.canAccessAdmin;
    const isLoggedIn = Boolean(auth.user);

    const navigationItems = navigationItemsFor(
        isAdmin,
        isLoggedIn,
        auth.delegatesCount > 0,
        terms,
    );

    const isOnDelegates = isCurrentUrl(home());
    const isOnLogin = isCurrentUrl(login());
    const isOnAuthPage = component.startsWith('auth/');

    const isActive = (item: NavigationItem): boolean =>
        item.href !== null && isCurrentUrl(item.href);

    const handleLogout = () => {
        router.flushAll();
    };

    return (
        <header className="flex h-13 border-b border-gray-300 bg-white dark:border-dark-700 dark:bg-dark-900">
            <div className="flex flex-1 items-center justify-between gap-4 py-2 pr-4 pl-6">
                <Link
                    href={home()}
                    aria-label="ARK Lighthouse"
                    className="flex items-center gap-3 rounded-md text-gray-900 outline-none focus-visible:ring-3 focus-visible:ring-blue-600/50 dark:text-white"
                >
                    <AppLogo nameClassName="max-sm:hidden" />
                </Link>

                <nav aria-label="Main" className="hidden md:block">
                    {isLoggedIn ? (
                        <div className="flex items-center gap-2">
                            {navigationItems.map((item) => (
                                <AccountNavigationItem
                                    key={item.title}
                                    item={item}
                                    isActive={isActive(item)}
                                />
                            ))}
                        </div>
                    ) : (
                        <Button
                            asChild
                            variant="outline"
                            className={cn(
                                'h-auto rounded px-3 py-1.5 font-semibold shadow-none transition-default',
                                isOnDelegates
                                    ? 'border-blue-200 bg-blue-50 text-blue-600 hover:bg-blue-100 hover:text-blue-600 dark:border-dark-700 dark:bg-dark-950 dark:text-dark-50 dark:hover:bg-dark-950 dark:hover:text-dark-50'
                                    : 'border-transparent bg-transparent text-gray-700 hover:bg-gray-100 hover:text-gray-900 dark:text-dark-200 dark:hover:bg-dark-700 dark:hover:text-dark-50',
                            )}
                        >
                            <Link
                                href={home()}
                                aria-current={
                                    isOnDelegates ? 'page' : undefined
                                }
                            >
                                <span className="flex size-4 items-center justify-center">
                                    <UsersIcon aria-hidden="true" />
                                </span>
                                {capitalise(terms.plural)}
                            </Link>
                        </Button>
                    )}
                </nav>

                <DropdownMenu modal={false}>
                    <DropdownMenuTrigger
                        aria-label="Open menu"
                        className={cn(ICON_BUTTON_CLASS_NAME, 'md:hidden')}
                    >
                        <span className="flex size-4 items-center justify-center">
                            <MenuIcon aria-hidden="true" />
                        </span>
                    </DropdownMenuTrigger>
                    <DropdownMenuContent
                        align="end"
                        sideOffset={5}
                        className="flex min-w-25 flex-col rounded-lg border-gray-300 bg-white p-0 py-0.5 shadow-[0px_5px_1px_rgba(92,102,114,0.01),0px_3px_1px_rgba(92,102,114,0.05),0px_1px_0.5px_rgba(92,102,114,0.09),0px_0px_0.5px_rgba(92,102,114,0.1)] dark:border-dark-700 dark:bg-dark-900 dark:shadow-[0px_5px_1px_rgba(25,29,34,0.01),0px_3px_1px_rgba(25,29,34,0.05),0px_1px_0.5px_rgba(25,29,34,0.09),0px_0px_0.5px_rgba(25,29,34,0.1)]"
                    >
                        {navigationItems.map((item) => (
                            <MobileNavigationItem
                                key={item.title}
                                item={item}
                                isActive={isActive(item)}
                            />
                        ))}
                        <MobileThemeSwitcher />
                    </DropdownMenuContent>
                </DropdownMenu>
            </div>

            {isLoggedIn ? (
                <div className="flex items-center gap-2 border-l border-gray-300 py-2.5 pr-6 pl-4 dark:border-dark-700">
                    <NotificationsDropdown />
                    <ThemeToggleButton className="max-md:hidden" />
                    <Link
                        href={logout()}
                        as="button"
                        aria-label="Log out"
                        onClick={handleLogout}
                        className={ICON_BUTTON_CLASS_NAME}
                    >
                        <span className="flex size-4 items-center justify-center">
                            <LogoutIcon aria-hidden="true" />
                        </span>
                    </Link>
                </div>
            ) : (
                <>
                    <div className="hidden items-center border-l border-gray-300 px-4 py-2.5 md:flex dark:border-dark-700">
                        <ThemeToggleButton />
                    </div>

                    <div className="flex items-center border-l border-gray-300 py-2 pr-6 pl-4 dark:border-dark-700">
                        <Button
                            asChild
                            variant="primary"
                            className={cn(
                                'px-3 dark:bg-dark-blue-500 dark:hover:bg-blue-700',
                                isOnAuthPage &&
                                    'bg-gray-200 text-gray-500 hover:bg-gray-200 dark:bg-dark-700 dark:text-dark-200 dark:hover:bg-dark-700',
                            )}
                        >
                            <Link
                                href={login()}
                                aria-current={isOnLogin ? 'page' : undefined}
                            >
                                Log In
                            </Link>
                        </Button>
                    </div>
                </>
            )}
        </header>
    );
}
