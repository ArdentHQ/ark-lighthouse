import { describe, expect, it } from 'vitest';
import {
    capitalise,
    cn,
    formatNumber,
    formatPercentage,
    formatRank,
    toUrl,
    truncateMiddle,
    withoutDefaults,
} from '@/lib/utils';

describe('cn', () => {
    it('joins conditional classes and lets later tailwind classes win', () => {
        expect(cn('a', undefined, { c: true, d: false })).toBe('a c');
        expect(cn('px-2 text-sm', 'px-4')).toBe('text-sm px-4');
    });
});

describe('toUrl', () => {
    it('returns string urls as they are', () => {
        expect(toUrl('/delegates')).toBe('/delegates');
    });

    it('returns the url of a route definition', () => {
        expect(toUrl({ url: '/delegates', method: 'get' })).toBe('/delegates');
    });
});

describe('truncateMiddle', () => {
    it('keeps values that fit in both visible ends', () => {
        expect(truncateMiddle('abcdefgh', 4)).toBe('abcdefgh');
    });

    it('keeps the given number of characters on each side of an ellipsis', () => {
        expect(truncateMiddle('abcdefghi', 4)).toBe('abcd...fghi');
    });
});

describe('formatNumber', () => {
    it('groups thousands with commas', () => {
        expect(formatNumber(1234567)).toBe('1,234,567');
        expect(formatNumber(0)).toBe('0');
    });
});

describe('formatPercentage', () => {
    it('formats a ratio as a percentage with at most one decimal', () => {
        expect(formatPercentage(0.1234)).toBe('12.3%');
        expect(formatPercentage(1)).toBe('100%');
        expect(formatPercentage(0)).toBe('0%');
    });
});

describe('formatRank', () => {
    it('formats the rank as a number', () => {
        expect(formatRank(1200)).toBe('1,200');
    });

    it('shows a dash when there is no rank', () => {
        expect(formatRank(null)).toBe('-');
    });
});

describe('capitalise', () => {
    it('uppercases the first letter and leaves the rest', () => {
        expect(capitalise('delegate')).toBe('Delegate');
        expect(capitalise('Delegate')).toBe('Delegate');
    });
});

describe('withoutDefaults', () => {
    it('leaves out values that match their default', () => {
        expect(
            withoutDefaults(
                { per_page: 51, direction: 'asc', search: 'nova' },
                { per_page: 51, direction: 'asc' },
            ),
        ).toEqual({
            per_page: undefined,
            direction: undefined,
            search: 'nova',
        });
    });

    it('keeps values that differ from their default', () => {
        expect(
            withoutDefaults(
                { per_page: 10, direction: 'desc' },
                { per_page: 51, direction: 'asc' },
            ),
        ).toEqual({ per_page: 10, direction: 'desc' });
    });
});
