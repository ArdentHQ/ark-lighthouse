const activationDateFormatter = new Intl.DateTimeFormat('en-US', {
    day: 'numeric',
    month: 'short',
    hour: '2-digit',
    minute: '2-digit',
    hourCycle: 'h23',
    timeZone: 'UTC',
});

const hourInMilliseconds = 60 * 60 * 1000;

export function formatActivationDate(activatesAt: string): string {
    const parts = Object.fromEntries(
        activationDateFormatter
            .formatToParts(new Date(activatesAt))
            .map((part) => [part.type, part.value]),
    );

    return `${parts.day} ${parts.month}, ${parts.hour}:${parts.minute}`;
}

export function formatTimeUntil(date: string, now: number): string {
    const hours = Math.round(
        (new Date(date).getTime() - now) / hourInMilliseconds,
    );

    if (hours < 1) {
        return '<1h';
    }

    if (hours < 48) {
        return `~${hours}h`;
    }

    return `~${Math.round(hours / 24)}d`;
}

const daysWithHoursBelow = 7;

/**
 * Time until a milestone, keeping the hours while it is under a week away:
 * "~5h", "~4d 6h", "~54d".
 */
export function formatMilestoneCountdown(date: string, now: number): string {
    const hours = Math.round(
        (new Date(date).getTime() - now) / hourInMilliseconds,
    );

    if (hours < 1) {
        return '<1h';
    }

    if (hours < 24) {
        return `~${hours}h`;
    }

    const days = Math.floor(hours / 24);
    const remainingHours = hours % 24;

    if (days >= daysWithHoursBelow) {
        return `~${Math.round(hours / 24)}d`;
    }

    return remainingHours === 0 ? `~${days}d` : `~${days}d ${remainingHours}h`;
}

export function isWithinMilestoneWeek(date: string, now: number): boolean {
    return (
        new Date(date).getTime() - now <
        daysWithHoursBelow * 24 * hourInMilliseconds
    );
}

const calendarDateFormatter = new Intl.DateTimeFormat('en-US', {
    day: 'numeric',
    month: 'short',
    year: 'numeric',
    timeZone: 'UTC',
});

export function formatCalendarDate(date: string): string {
    const parts = Object.fromEntries(
        calendarDateFormatter
            .formatToParts(new Date(date))
            .map((part) => [part.type, part.value]),
    );

    return `${parts.day} ${parts.month} ${parts.year}`;
}

const dayMonthFormatter = new Intl.DateTimeFormat('en-US', {
    day: 'numeric',
    month: 'short',
    timeZone: 'UTC',
});

export function formatDayMonth(date: string): string {
    const parts = Object.fromEntries(
        dayMonthFormatter
            .formatToParts(new Date(date))
            .map((part) => [part.type, part.value]),
    );

    return `${parts.day} ${parts.month}`;
}

const minuteInMilliseconds = 60 * 1000;

/**
 * When a notification arrived: "20 min ago" and "2 hours ago" within the
 * day, "Yesterday", then the calendar date.
 */
export function formatNotificationTime(date: string, now: number): string {
    const elapsed = now - new Date(date).getTime();
    const minutes = Math.floor(elapsed / minuteInMilliseconds);
    const hours = Math.floor(elapsed / hourInMilliseconds);

    if (minutes < 1) {
        return 'Just now';
    }

    if (hours < 1) {
        return `${minutes} min ago`;
    }

    if (hours < 24) {
        return hours === 1 ? '1 hour ago' : `${hours} hours ago`;
    }

    if (hours < 48) {
        return 'Yesterday';
    }

    return formatCalendarDate(date);
}
