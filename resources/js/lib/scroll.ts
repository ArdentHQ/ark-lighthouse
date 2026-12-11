const scrollOffset = 16;

export function scrollToTopOf(element: HTMLElement | null): void {
    if (element === null) {
        return;
    }

    const { top } = element.getBoundingClientRect();

    if (top >= 0) {
        return;
    }

    const prefersReducedMotion = window.matchMedia(
        '(prefers-reduced-motion: reduce)',
    ).matches;

    window.scrollTo({
        top: window.scrollY + top - scrollOffset,
        behavior: prefersReducedMotion ? 'auto' : 'smooth',
    });
}
