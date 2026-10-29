import assert from 'node:assert/strict';
import { describe, it } from 'node:test';
import { formatActivationDate, formatTimeUntil } from './dates.ts';

const now = Date.parse('2026-01-01T00:00:00Z');

function hoursFromNow(hours: number): string {
    return new Date(now + hours * 60 * 60 * 1000).toISOString();
}

describe('formatActivationDate', () => {
    it('formats the date as day, short month and 24-hour UTC time', () => {
        assert.equal(
            formatActivationDate('2026-03-05T09:07:00Z'),
            '5 Mar, 09:07',
        );
        assert.equal(
            formatActivationDate('2026-01-01T00:00:00Z'),
            '1 Jan, 00:00',
        );
    });

    it('converts offset timestamps to UTC', () => {
        assert.equal(
            formatActivationDate('2026-03-05T23:30:00-02:00'),
            '6 Mar, 01:30',
        );
    });
});

describe('formatTimeUntil', () => {
    it('shows less than an hour for dates under half an hour away or in the past', () => {
        assert.equal(formatTimeUntil(hoursFromNow(0.4), now), '<1h');
        assert.equal(formatTimeUntil(hoursFromNow(-5), now), '<1h');
    });

    it('shows rounded hours below two days', () => {
        assert.equal(formatTimeUntil(hoursFromNow(0.5), now), '~1h');
        assert.equal(formatTimeUntil(hoursFromNow(47), now), '~47h');
    });

    it('shows rounded days from two days on', () => {
        assert.equal(formatTimeUntil(hoursFromNow(47.6), now), '~2d');
        assert.equal(formatTimeUntil(hoursFromNow(48), now), '~2d');
        assert.equal(formatTimeUntil(hoursFromNow(84), now), '~4d');
    });
});
