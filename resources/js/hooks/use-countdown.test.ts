import { describe, expect, it } from 'vitest';
import { formatCountdown } from '@/hooks/use-countdown';

describe('formatCountdown', () => {
    it('formats seconds as minutes and zero-padded seconds', () => {
        expect(formatCountdown(0)).toBe('0:00');
        expect(formatCountdown(65)).toBe('1:05');
        expect(formatCountdown(3599)).toBe('59:59');
    });

    it('keeps counting minutes past an hour', () => {
        expect(formatCountdown(3600)).toBe('60:00');
    });
});
