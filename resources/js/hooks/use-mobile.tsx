import { useCallback, useSyncExternalStore } from 'react';

const MOBILE_BREAKPOINT = 768;

function mediaQueryFor(breakpoint: number): MediaQueryList | undefined {
    return typeof window === 'undefined'
        ? undefined
        : window.matchMedia(`(max-width: ${breakpoint - 1}px)`);
}

function getServerSnapshot(): boolean {
    return false;
}

export function useIsMobile(breakpoint: number = MOBILE_BREAKPOINT): boolean {
    const subscribe = useCallback(
        (callback: (event: MediaQueryListEvent) => void) => {
            const mql = mediaQueryFor(breakpoint);

            if (!mql) {
                return () => {};
            }

            mql.addEventListener('change', callback);

            return () => {
                mql.removeEventListener('change', callback);
            };
        },
        [breakpoint],
    );

    const isSmallerThanBreakpoint = useCallback(
        (): boolean => mediaQueryFor(breakpoint)?.matches ?? false,
        [breakpoint],
    );

    return useSyncExternalStore(
        subscribe,
        isSmallerThanBreakpoint,
        getServerSnapshot,
    );
}
