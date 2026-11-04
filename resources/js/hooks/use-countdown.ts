import { useEffect, useState } from 'react';

function secondsUntil(deadline: string): number {
    return Math.max(
        0,
        Math.ceil((new Date(deadline).getTime() - Date.now()) / 1000),
    );
}

/**
 * Seconds left until the given ISO 8601 deadline, updated every second and
 * never below zero.
 */
export function useCountdown(deadline: string): number {
    const [secondsRemaining, setSecondsRemaining] = useState(() =>
        secondsUntil(deadline),
    );
    const [countedDeadline, setCountedDeadline] = useState(deadline);

    if (deadline !== countedDeadline) {
        setCountedDeadline(deadline);
        setSecondsRemaining(secondsUntil(deadline));
    }

    useEffect(() => {
        const interval = window.setInterval(() => {
            const remaining = secondsUntil(deadline);

            setSecondsRemaining(remaining);

            if (remaining === 0) {
                window.clearInterval(interval);
            }
        }, 1000);

        return () => window.clearInterval(interval);
    }, [deadline]);

    return secondsRemaining;
}

export function formatCountdown(seconds: number): string {
    const minutes = Math.floor(seconds / 60);
    const remainder = seconds % 60;

    return `${minutes}:${remainder.toString().padStart(2, '0')}`;
}
