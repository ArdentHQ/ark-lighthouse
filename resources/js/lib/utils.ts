import type { InertiaLinkProps } from '@inertiajs/react';
import { clsx } from 'clsx';
import type { ClassValue } from 'clsx';
import { twMerge } from 'tailwind-merge';
import type { ListQuery, SortDirection } from '@/types';

export const DEFAULT_SORT_DIRECTION: SortDirection = 'asc';

export function cn(...inputs: ClassValue[]) {
    return twMerge(clsx(inputs));
}

export function toUrl(url: NonNullable<InertiaLinkProps['href']>): string {
    return typeof url === 'string' ? url : url.url;
}

export function truncateMiddle(
    value: string,
    visibleCharacters: number,
): string {
    if (value.length <= visibleCharacters * 2) {
        return value;
    }

    return `${value.slice(0, visibleCharacters)}...${value.slice(-visibleCharacters)}`;
}

const numberFormatter = new Intl.NumberFormat('en-US');

const percentageFormatter = new Intl.NumberFormat('en-US', {
    style: 'percent',
    maximumFractionDigits: 1,
});

export function formatNumber(value: number): string {
    return numberFormatter.format(value);
}

export function formatPercentage(ratio: number): string {
    return percentageFormatter.format(ratio);
}

export function formatRank(rank: number | null): string {
    return rank === null ? '-' : formatNumber(rank);
}

export function capitalise(value: string): string {
    return value.charAt(0).toUpperCase() + value.slice(1);
}

/**
 * Leave out the query values the server falls back to anyway, so list URLs
 * only carry what the visitor changed.
 */
export function withoutDefaults(
    query: ListQuery,
    defaults: ListQuery,
): ListQuery {
    return Object.fromEntries(
        Object.entries(query).map(([key, value]) => [
            key,
            value === defaults[key] ? undefined : value,
        ]),
    );
}
