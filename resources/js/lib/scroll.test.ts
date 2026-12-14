import { afterEach, beforeEach, describe, expect, it, vi } from 'vitest';
import { scrollToTopOf } from '@/lib/scroll';

const elementAt = (top: number): HTMLElement =>
    ({ getBoundingClientRect: () => ({ top }) }) as HTMLElement;

describe('scrollToTopOf', () => {
    const scrollTo = vi.fn();
    let prefersReducedMotion = false;

    beforeEach(() => {
        prefersReducedMotion = false;
        vi.stubGlobal('window', {
            scrollY: 1000,
            scrollTo,
            matchMedia: () => ({ matches: prefersReducedMotion }),
        });
    });

    afterEach(() => {
        scrollTo.mockReset();
        vi.unstubAllGlobals();
    });

    it('scrolls up to just above an element whose top is off screen', () => {
        scrollToTopOf(elementAt(-400));

        expect(scrollTo).toHaveBeenCalledWith({ top: 584, behavior: 'smooth' });
    });

    it('jumps instead of animating when reduced motion is preferred', () => {
        prefersReducedMotion = true;

        scrollToTopOf(elementAt(-400));

        expect(scrollTo).toHaveBeenCalledWith({ top: 584, behavior: 'auto' });
    });

    it('stays put when the element top is already on screen', () => {
        scrollToTopOf(elementAt(0));
        scrollToTopOf(elementAt(250));

        expect(scrollTo).not.toHaveBeenCalled();
    });

    it('does nothing without an element', () => {
        scrollToTopOf(null);

        expect(scrollTo).not.toHaveBeenCalled();
    });
});
