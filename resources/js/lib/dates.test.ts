import { describe, expect, it } from 'vitest';
import {
    formatActivationDate,
    formatCalendarDate,
    formatDayMonth,
    formatMilestoneCountdown,
    formatNotificationTime,
    formatTimeUntil,
    isWithinMilestoneWeek,
} from '@/lib/dates';

const now = Date.parse('2026-01-01T00:00:00Z');

function hoursFromNow(hours: number): string {
    return new Date(now + hours * 60 * 60 * 1000).toISOString();
}

describe('formatActivationDate', () => {
    it('formats the date as day, short month and 24-hour UTC time', () => {
        expect(formatActivationDate('2026-03-05T09:07:00Z')).toBe(
            '5 Mar, 09:07',
        );
        expect(formatActivationDate('2026-01-01T00:00:00Z')).toBe(
            '1 Jan, 00:00',
        );
    });

    it('converts offset timestamps to UTC', () => {
        expect(formatActivationDate('2026-03-05T23:30:00-02:00')).toBe(
            '6 Mar, 01:30',
        );
    });
});

describe('formatCalendarDate', () => {
    it('formats the date as day, short month and year in UTC', () => {
        expect(formatCalendarDate('2026-10-29T14:31:51Z')).toBe('29 Oct 2026');
        expect(formatCalendarDate('2026-12-31T23:30:00-02:00')).toBe(
            '1 Jan 2027',
        );
    });
});

describe('formatTimeUntil', () => {
    it('shows less than an hour for dates under half an hour away or in the past', () => {
        expect(formatTimeUntil(hoursFromNow(0.4), now)).toBe('<1h');
        expect(formatTimeUntil(hoursFromNow(-5), now)).toBe('<1h');
    });

    it('shows rounded hours below two days', () => {
        expect(formatTimeUntil(hoursFromNow(0.5), now)).toBe('~1h');
        expect(formatTimeUntil(hoursFromNow(47), now)).toBe('~47h');
    });

    it('shows rounded days from two days on', () => {
        expect(formatTimeUntil(hoursFromNow(47.6), now)).toBe('~2d');
        expect(formatTimeUntil(hoursFromNow(48), now)).toBe('~2d');
        expect(formatTimeUntil(hoursFromNow(84), now)).toBe('~4d');
    });
});

describe('formatCalendarDate', () => {
    it('formats the date as day, short month and year', () => {
        expect(formatCalendarDate('2026-03-05T09:07:00Z')).toBe('5 Mar 2026');
    });

    it('uses the UTC day for offset timestamps', () => {
        expect(formatCalendarDate('2026-12-31T23:30:00-02:00')).toBe(
            '1 Jan 2027',
        );
    });
});

describe('formatDayMonth', () => {
    it('formats the date as day and short month in UTC', () => {
        expect(formatDayMonth('2026-09-09T10:00:00Z')).toBe('9 Sep');
        expect(formatDayMonth('2026-12-31T23:30:00-02:00')).toBe('1 Jan');
    });
});

describe('formatMilestoneCountdown', () => {
    it('shows less than an hour for dates under half an hour away or in the past', () => {
        expect(formatMilestoneCountdown(hoursFromNow(0.4), now)).toBe('<1h');
        expect(formatMilestoneCountdown(hoursFromNow(-5), now)).toBe('<1h');
    });

    it('shows rounded hours below a day', () => {
        expect(formatMilestoneCountdown(hoursFromNow(5.4), now)).toBe('~5h');
        expect(formatMilestoneCountdown(hoursFromNow(23.4), now)).toBe('~23h');
    });

    it('shows days with the remaining hours below a week', () => {
        expect(formatMilestoneCountdown(hoursFromNow(102), now)).toBe('~4d 6h');
        expect(formatMilestoneCountdown(hoursFromNow(48), now)).toBe('~2d');
        expect(formatMilestoneCountdown(hoursFromNow(167), now)).toBe(
            '~6d 23h',
        );
    });

    it('shows rounded days from a week on', () => {
        expect(formatMilestoneCountdown(hoursFromNow(168), now)).toBe('~7d');
        expect(formatMilestoneCountdown(hoursFromNow(54 * 24 + 13), now)).toBe(
            '~55d',
        );
    });
});

describe('isWithinMilestoneWeek', () => {
    it('is true for dates less than a week away', () => {
        expect(isWithinMilestoneWeek(hoursFromNow(167), now)).toBe(true);
        expect(isWithinMilestoneWeek(hoursFromNow(168), now)).toBe(false);
    });
});

describe('formatNotificationTime', () => {
    const now = Date.parse('2026-10-26T12:00:00Z');
    const minutesAgo = (minutes: number): string =>
        new Date(now - minutes * 60 * 1000).toISOString();

    it('says just now within the first minute', () => {
        expect(formatNotificationTime(minutesAgo(0.5), now)).toBe('Just now');
    });

    it('counts minutes within the first hour', () => {
        expect(formatNotificationTime(minutesAgo(20), now)).toBe('20 min ago');
    });

    it('counts hours within the day', () => {
        expect(formatNotificationTime(minutesAgo(60), now)).toBe('1 hour ago');
        expect(formatNotificationTime(minutesAgo(150), now)).toBe(
            '2 hours ago',
        );
    });

    it('says yesterday within the second day', () => {
        expect(formatNotificationTime(minutesAgo(30 * 60), now)).toBe(
            'Yesterday',
        );
    });

    it('shows the calendar date after that', () => {
        expect(formatNotificationTime('2026-10-24T08:00:00Z', now)).toBe(
            '24 Oct 2026',
        );
    });
});
