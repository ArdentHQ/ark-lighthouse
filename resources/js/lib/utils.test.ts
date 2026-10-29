import assert from 'node:assert/strict';
import { describe, it } from 'node:test';
import {
    cn,
    formatNumber,
    formatPercentage,
    formatRank,
    toUrl,
    truncateMiddle,
} from './utils.ts';

describe('cn', () => {
    it('joins conditional classes and lets later tailwind classes win', () => {
        assert.equal(cn('a', undefined, { c: true, d: false }), 'a c');
        assert.equal(cn('px-2 text-sm', 'px-4'), 'text-sm px-4');
    });
});

describe('toUrl', () => {
    it('returns string urls as they are', () => {
        assert.equal(toUrl('/delegates'), '/delegates');
    });

    it('returns the url of a route definition', () => {
        assert.equal(toUrl({ url: '/delegates', method: 'get' }), '/delegates');
    });
});

describe('truncateMiddle', () => {
    it('keeps values that fit in both visible ends', () => {
        assert.equal(truncateMiddle('abcdefgh', 4), 'abcdefgh');
    });

    it('keeps the given number of characters on each side of an ellipsis', () => {
        assert.equal(truncateMiddle('abcdefghi', 4), 'abcd...fghi');
    });
});

describe('formatNumber', () => {
    it('groups thousands with commas', () => {
        assert.equal(formatNumber(1234567), '1,234,567');
        assert.equal(formatNumber(0), '0');
    });
});

describe('formatPercentage', () => {
    it('formats a ratio as a percentage with at most one decimal', () => {
        assert.equal(formatPercentage(0.1234), '12.3%');
        assert.equal(formatPercentage(1), '100%');
        assert.equal(formatPercentage(0), '0%');
    });
});

describe('formatRank', () => {
    it('formats the rank as a number', () => {
        assert.equal(formatRank(1200), '1,200');
    });

    it('shows a dash when there is no rank', () => {
        assert.equal(formatRank(null), '-');
    });
});
